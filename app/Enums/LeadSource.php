<?php

namespace App\Enums;

enum LeadSource: string
{
    case WalkIn = 'walk_in';
    case Website = 'website';
    case Phone = 'phone';
    case Referral = 'referral';
    case Marketplace = 'marketplace';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Walk-in',
            default => ucfirst($this->value),
        };
    }
}
