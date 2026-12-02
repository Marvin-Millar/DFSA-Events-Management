<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DietaryRequirement: string implements HasLabel
{
    case None = 'none';
    case Vegetarian = 'vegetarian';
    case Vegan = 'vegan';
    case Halaal = 'halaal';
    case Kosher = 'kosher';
    case GlutenFree = 'gluten_free';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::None => 'No special requirements',
            self::GlutenFree => 'Gluten free',
            default => ucfirst($this->value),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $d) => [$d->value => $d->getLabel()])
            ->all();
    }
}
