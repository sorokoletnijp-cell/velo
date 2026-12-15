<?php

declare(strict_types=1);

namespace App\Policies;

final class StandardPolicy extends AbstractRentalPolicy
{
    public function title(): string
    {
        return 'Стандарт';
    }

    public function maxActive(): int
    {
        return 2;
    }

    public function discount(): float
    {
        return 0.0;
    }
}
