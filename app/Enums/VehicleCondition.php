<?php

namespace App\Enums;

enum VehicleCondition: string
{
    case New = 'new';
    case Used = 'used';
    case Certified = 'certified';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Used => 'Used',
            self::Certified => 'Certified Pre-Owned',
        };
    }
}
