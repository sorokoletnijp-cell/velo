<?php

declare(strict_types=1);

namespace App\Enums;

enum RentalStatus: string
{
    case Active = 'active';
    case Overdue = 'overdue';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Активна',
            self::Overdue => 'Просрочена',
            self::Closed => 'Закрыта',
        };
    }
}
