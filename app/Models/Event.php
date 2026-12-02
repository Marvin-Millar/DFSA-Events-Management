<?php

namespace App\Models;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'format' => EventFormat::class,
            'status' => EventStatus::class,
            'rsvp_closing_date' => 'date',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $event) {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug($event->name, $event->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'event';
        $slug = $base;
        $i = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function days(): HasMany
    {
        return $this->hasMany(EventDay::class)->orderBy('date')->orderBy('start_time');
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    /* ------------------------------------------------------------ badge */

    public function getBadgeHeadlineAttribute(): string
    {
        return (string) ($this->badge_title ?: $this->name);
    }

    /** The day a scanner should default to: today's, else the nearest upcoming. */
    public function currentDay(): ?EventDay
    {
        $days = $this->days()->get();

        return $days->firstWhere(fn (EventDay $d) => $d->date->isToday())
            ?? $days->first(fn (EventDay $d) => $d->date->isFuture())
            ?? $days->last();
    }

    /* ----------------------------------------------------------- scopes */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', EventStatus::Published);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereHas('days', fn (Builder $d) => $d->whereDate('date', '>=', today()))
                ->orWhereDoesntHave('days');
        });
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->whereHas('days')
            ->whereDoesntHave('days', fn (Builder $d) => $d->whereDate('date', '>=', today()));
    }

    /* ------------------------------------------------------------ media */

    protected function fileUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->fileUrl($this->banner);
    }

    public function getPartnerLogoUrlAttribute(): ?string
    {
        return $this->fileUrl($this->partner_logo);
    }

    public function getAgendaUrlAttribute(): ?string
    {
        return $this->fileUrl($this->agenda_pdf);
    }

    public function getDirectionsUrlAttribute(): ?string
    {
        if (filled($this->map_url)) {
            return $this->map_url;
        }

        $target = collect([$this->venue, $this->address])->filter()->implode(', ');

        return filled($target)
            ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($target)
            : null;
    }

    /* ------------------------------------------------------------ dates */

    public function getStartDateAttribute(): ?Carbon
    {
        $date = $this->days->min('date');

        return $date ? Carbon::parse($date) : null;
    }

    public function getEndDateAttribute(): ?Carbon
    {
        $date = $this->days->max('date');

        return $date ? Carbon::parse($date) : null;
    }

    public function getDateRangeAttribute(): string
    {
        $start = $this->start_date;
        $end = $this->end_date;

        if (! $start) {
            return 'Date to be confirmed';
        }

        if (! $end || $start->isSameDay($end)) {
            return $start->format('j F Y');
        }

        if ($start->isSameMonth($end) && $start->isSameYear($end)) {
            return $start->format('j').' – '.$end->format('j F Y');
        }

        return $start->format('j M Y').' – '.$end->format('j M Y');
    }

    public function getShortDateAttribute(): string
    {
        return $this->start_date?->format('M j, Y') ?? 'TBC';
    }

    public function getDurationLabelAttribute(): ?string
    {
        $day = $this->days->first();

        if (! $day || ! $day->start_time) {
            return null;
        }

        $start = Carbon::parse($day->start_time)->format('g.ia');
        $end = $day->end_time ? Carbon::parse($day->end_time)->format('g.ia') : null;

        return $end ? "{$start} to {$end}" : $start;
    }

    public function isMultiDay(): bool
    {
        return $this->days->count() > 1;
    }

    /* ------------------------------------------------------------- rsvp */

    public function confirmedAttendeesCount(): int
    {
        return $this->attendees()
            ->whereIn('registration_status', [
                RegistrationStatus::Registered->value,
                RegistrationStatus::Attended->value,
            ])
            ->count();
    }

    public function enforcesCapacity(): bool
    {
        return $this->capacity !== null && $this->format->enforcesCapacity();
    }

    public function seatsRemaining(): ?int
    {
        if (! $this->enforcesCapacity()) {
            return null;
        }

        return max(0, $this->capacity - $this->confirmedAttendeesCount());
    }

    public function isFull(): bool
    {
        return $this->enforcesCapacity() && $this->seatsRemaining() === 0;
    }

    public function rsvpHasClosed(): bool
    {
        return $this->rsvp_closing_date !== null
            && $this->rsvp_closing_date->endOfDay()->isPast();
    }

    public function hasFinished(): bool
    {
        return $this->end_date !== null && $this->end_date->endOfDay()->isPast();
    }

    public function isPublished(): bool
    {
        return $this->status === EventStatus::Published;
    }

    public function canAcceptRsvps(): bool
    {
        return $this->isPublished()
            && ! $this->rsvpHasClosed()
            && ! $this->isFull()
            && ! $this->hasFinished();
    }

    public function rsvpClosedReason(): ?string
    {
        return match (true) {
            ! $this->isPublished() => 'Registration for this event is not open yet.',
            $this->hasFinished() => 'This event has already taken place.',
            $this->rsvpHasClosed() => 'RSVPs closed on '.$this->rsvp_closing_date->format('j F Y').'.',
            $this->isFull() => 'This event has reached full capacity.',
            default => null,
        };
    }
}
