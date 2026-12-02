<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EventFormat: string implements HasColor, HasLabel
{
    case InPerson = 'in_person';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function getLabel(): string
    {
        return match ($this) {
            self::InPerson => 'In Person',
            self::Online => 'Online',
            self::Hybrid => 'Hybrid',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::InPerson => 'success',
            self::Online => 'info',
            self::Hybrid => 'warning',
        };
    }

    /** Online events are unlimited, so capacity is not enforced. */
    public function enforcesCapacity(): bool
    {
        return $this !== self::Online;
    }

    public function needsVenue(): bool
    {
        return $this !== self::Online;
    }
}
