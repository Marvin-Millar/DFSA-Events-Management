<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CheckInMethod: string implements HasColor, HasLabel
{
    case Qr = 'qr';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Qr => 'QR scan',
            self::Manual => 'Manual',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Qr => 'success',
            self::Manual => 'warning',
        };
    }
}
