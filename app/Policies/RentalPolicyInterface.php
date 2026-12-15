<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bicycle;
use App\Models\Client;
use App\Support\RentalDecision;

/** Стратегия правил выдачи: лимит и скидка зависят от тарифа клиента. */
interface RentalPolicyInterface
{
    public function title(): string;

    public function maxActive(): int;

    public function discount(): float;

    public function evaluate(Client $client, Bicycle $bike, int $activeCount): RentalDecision;
}
