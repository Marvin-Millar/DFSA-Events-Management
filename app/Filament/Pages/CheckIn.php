<?php

namespace App\Filament\Pages;

use App\Enums\CheckInMethod;
use App\Enums\EventFormat;
use App\Enums\RegistrationStatus;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventDay;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class CheckIn extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Event day check-in';

    protected static string $view = 'filament.pages.check-in';

    public ?int $eventId = null;

    public ?int $dayId = null;

    public string $search = '';

    /** @var array<int, array<string, string>> */
    public array $feed = [];

    public function mount(): void
    {
        $this->eventId = Event::query()
            ->published()
            ->upcoming()
            ->with('days')
            ->get()
            ->sortBy(fn (Event $e) => $e->start_date?->timestamp ?? PHP_INT_MAX)
            ->first()?->id;

        $this->syncDay();
    }

    public function updatedEventId(): void
    {
        $this->syncDay();
        $this->feed = [];
    }

    protected function syncDay(): void
    {
        $this->dayId = $this->event?->currentDay()?->id;
    }

    /* ------------------------------------------------------------- state */

    public function getEventProperty(): ?Event
    {
        return $this->eventId
            ? Event::with('days')->find($this->eventId)
            : null;
    }

    public function getDayProperty(): ?EventDay
    {
        return $this->dayId ? EventDay::find($this->dayId) : null;
    }

    /** @return Collection<int, Event> */
    public function getEventOptionsProperty(): Collection
    {
        return Event::query()
            ->published()
            ->with('days')
            ->get()
            ->sortByDesc(fn (Event $e) => $e->start_date?->timestamp ?? 0)
            ->values();
    }

    /** @return Collection<int, Attendee> */
    public function getResultsProperty(): Collection
    {
        if (! $this->event || mb_strlen(trim($this->search)) < 2) {
            return collect();
        }

        $term = '%'.trim($this->search).'%';

        return $this->event->attendees()
            ->where(fn ($q) => $q
                ->where('first_name', 'like', $term)
                ->orWhere('last_name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('company', 'like', $term)
                ->orWhere('qr_token', 'like', $term))
            ->orderBy('last_name')
            ->limit(15)
            ->get();
    }

    public function getStatsProperty(): array
    {
        if (! $this->event) {
            return ['registered' => 0, 'in' => 0];
        }

        return [
            'registered' => $this->event->attendees()
                ->whereIn('registration_status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::Attended->value,
                ])->count(),
            'in' => $this->event->attendees()
                ->whereHas('attendances', fn ($q) => $q->where('event_day_id', $this->dayId))
                ->count(),
        ];
    }

    public function isOnline(): bool
    {
        return $this->event?->format === EventFormat::Online;
    }

    /* ---------------------------------------------------------- check-in */

    /** Called by the camera scanner. The QR holds the full check-in URL. */
    public function scanned(string $payload): void
    {
        $token = trim(basename(parse_url(trim($payload), PHP_URL_PATH) ?: trim($payload)));

        $attendee = $this->event?->attendees()->where('qr_token', $token)->first()
            ?? Attendee::query()->where('qr_token', $token)->first();

        if (! $attendee) {
            $this->push('error', 'Not recognised', 'That code does not match any registration for this event.');

            return;
        }

        if ($this->event && $attendee->event_id !== $this->event->id) {
            $this->push('error', $attendee->full_name, 'Registered for a different event: '.$attendee->event->name);

            return;
        }

        $this->record($attendee, CheckInMethod::Qr);
    }

    public function markAttended(int $attendeeId): void
    {
        $attendee = $this->event?->attendees()->whereKey($attendeeId)->first();

        if ($attendee) {
            $this->record($attendee, CheckInMethod::Manual);
            $this->search = '';
        }
    }

    protected function record(Attendee $attendee, CheckInMethod $method): void
    {
        $day = $this->day;

        if ($attendee->hasCheckedInOn($day)) {
            $this->push('warning', $attendee->full_name, 'Already checked in — no second entry recorded.');

            return;
        }

        $attendee->checkIn($day, $method, auth()->id());

        $this->push('success', $attendee->full_name, trim(($attendee->company ?: '').' · '.$attendee->attendee_type->getLabel(), ' ·'));

        Notification::make()
            ->title($attendee->full_name.' checked in')
            ->success()
            ->send();
    }

    protected function push(string $tone, string $title, string $detail): void
    {
        array_unshift($this->feed, [
            'tone' => $tone,
            'title' => $title,
            'detail' => $detail,
            'time' => now()->format('H:i:s'),
        ]);

        $this->feed = array_slice($this->feed, 0, 12);
    }
}
