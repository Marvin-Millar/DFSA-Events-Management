<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AttendeeType: string implements HasColor, HasLabel
{
    case Delegate = 'delegate';
    case Speaker = 'speaker';
    case Exhibitor = 'exhibitor';
    case Organiser = 'organiser';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Delegate => 'gray',
            self::Speaker => 'info',
            self::Exhibitor => 'warning',
            self::Organiser => 'success',
        };
    }
}
