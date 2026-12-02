<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class EventDay extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function getLabelAttribute(): string
    {
        $date = $this->date->format('D j M Y');

        return $this->title ? "{$date} — {$this->title}" : $date;
    }

    public function isToday(): bool
    {
        return $this->date->isToday();
    }

    public function getTimeRangeAttribute(): ?string
    {
        if (! $this->start_time) {
            return null;
        }

        $start = Carbon::parse($this->start_time)->format('g.ia');
        $end = $this->end_time ? Carbon::parse($this->end_time)->format('g.ia') : null;

        return $end ? "{$start} to {$end}" : $start;
    }
}
