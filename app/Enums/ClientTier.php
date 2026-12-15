<?php

declare(strict_types=1);

namespace App\Enums;

enum ClientTier: string
{
    case Standard = 'standard';
    case Vip = 'vip';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Стандарт',
            self::Vip => 'VIP',
        };
    }
}
