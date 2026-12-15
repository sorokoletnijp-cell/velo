<?php

declare(strict_types=1);

namespace App\Policies;

final class VipPolicy extends AbstractRentalPolicy
{
    public const DISCOUNT = 0.10;

    public function title(): string
    {
        return 'VIP';
    }

    public function maxActive(): int
    {
        return 4;
    }

    public function discount(): float
    {
        return self::DISCOUNT;
    }
}
