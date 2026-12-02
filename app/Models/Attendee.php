<?php

namespace App\Models;

use App\Enums\AttendeeType;
use App\Enums\CheckInMethod;
use App\Enums\Province;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Attendee extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'attendee_type' => AttendeeType::class,
            'province' => Province::class,
            'registration_status' => RegistrationStatus::class,
            'registered_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'popia_accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $attendee) {
            $attendee->qr_token ??= (string) Str::uuid();
            $attendee->contact_token ??= (string) Str::uuid();
            $attendee->registered_at ??= now();
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getReferenceAttribute(): string
    {
        return strtoupper(substr((string) $this->qr_token, 0, 8));
    }

    /* --------------------------------------------------------- check-in */

    /**
     * Record attendance for one event day. Scanning the same badge twice on the
     * same day is a no-op rather than a duplicate — the desk can scan freely.
     */
    public function checkIn(?EventDay $day = null, CheckInMethod $method = CheckInMethod::Qr, ?int $userId = null): Attendance
    {
        $attendance = $this->attendances()->firstOrCreate(
            ['event_day_id' => $day?->id],
            [
                'checked_in_at' => now(),
                'method' => $method,
                'recorded_by' => $userId,
            ],
        );

        if ($this->registration_status !== RegistrationStatus::Attended) {
            $this->forceFill(['registration_status' => RegistrationStatus::Attended])->save();
        }

        return $attendance;
    }

    public function hasCheckedInOn(?EventDay $day): bool
    {
        return $this->attendances()->where('event_day_id', $day?->id)->exists();
    }

    public function attendedAnyDay(): bool
    {
        return $this->attendances()->exists();
    }

    public function isNoShow(): bool
    {
        return $this->registration_status === RegistrationStatus::Registered
            && ! $this->attendedAnyDay()
            && (bool) $this->event?->hasFinished();
    }
}
