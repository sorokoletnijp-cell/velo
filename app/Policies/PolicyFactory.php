<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ClientTier;
use App\Models\Client;

/** Фабрика стратегий: по тарифу клиента выбирает подходящую политику. */
final class PolicyFactory
{
    public function forClient(Client $client): RentalPolicyInterface
    {
        return $this->forTier($client->tier);
    }

    public function forTier(ClientTier $tier): RentalPolicyInterface
    {
        return match ($tier) {
            ClientTier::Vip => new VipPolicy(),
            ClientTier::Standard => new StandardPolicy(),
        };
    }
}
