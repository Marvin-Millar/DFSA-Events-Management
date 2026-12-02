<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Province: string implements HasLabel
{
    case EasternCape = 'eastern_cape';
    case FreeState = 'free_state';
    case Gauteng = 'gauteng';
    case KwaZuluNatal = 'kwazulu_natal';
    case Limpopo = 'limpopo';
    case Mpumalanga = 'mpumalanga';
    case NorthernCape = 'northern_cape';
    case NorthWest = 'north_west';
    case WesternCape = 'western_cape';
    case OutsideSouthAfrica = 'outside_south_africa';

    public function getLabel(): string
    {
        return match ($this) {
            self::EasternCape => 'Eastern Cape',
            self::FreeState => 'Free State',
            self::Gauteng => 'Gauteng',
            self::KwaZuluNatal => 'KwaZulu-Natal',
            self::Limpopo => 'Limpopo',
            self::Mpumalanga => 'Mpumalanga',
            self::NorthernCape => 'Northern Cape',
            self::NorthWest => 'North West',
            self::WesternCape => 'Western Cape',
            self::OutsideSouthAfrica => 'Outside South Africa',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $p) => [$p->value => $p->getLabel()])
            ->all();
    }
}
