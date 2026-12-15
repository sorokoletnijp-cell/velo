<?php

declare(strict_types=1);

namespace App\Enums;

enum BikeStatus: string
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Свободен',
            self::Rented => 'Выдан',
            self::Maintenance => 'На обслуживании',
        };
    }
}
