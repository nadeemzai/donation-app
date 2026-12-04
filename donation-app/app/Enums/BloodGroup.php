<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** ABO + Rh blood groups for the blood donor register. */
enum BloodGroup: string implements HasLabel
{
    case APositive = 'A+';
    case ANegative = 'A-';
    case BPositive = 'B+';
    case BNegative = 'B-';
    case ABPositive = 'AB+';
    case ABNegative = 'AB-';
    case OPositive = 'O+';
    case ONegative = 'O-';

    public function label(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        return $this->value;
    }

    /** @return array<string, string> value => label, for selects */
    public static function options(): array
    {
        return array_column(array_map(fn (self $g): array => [$g->value, $g->value], self::cases()), 1, 0);
    }
}
