<?php

namespace App\Enums;

enum ServiceType: string
{
    case OilChange = 'oil_change';
    case TireSwap = 'tire_swap';
    case BrakeService = 'brake_service';
    case Inspection = 'inspection';
    case Diagnostics = 'diagnostics';
    case Recall = 'recall';

    public function label(): string
    {
        return match ($this) {
            self::OilChange => 'Oil Change',
            self::TireSwap => 'Seasonal Tire Swap',
            self::BrakeService => 'Brake Service',
            self::Inspection => 'Multi-point Inspection',
            self::Diagnostics => 'Diagnostics',
            self::Recall => 'Recall Campaign',
        };
    }

    public function defaultDurationMinutes(): int
    {
        return match ($this) {
            self::OilChange, self::TireSwap => 45,
            self::Inspection, self::Recall => 60,
            self::Diagnostics => 90,
            self::BrakeService => 120,
        };
    }
}
