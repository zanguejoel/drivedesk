<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Sales = 'sales';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'General Manager',
            self::Sales => 'Sales Consultant',
            self::Service => 'Service Technician',
        };
    }
}
