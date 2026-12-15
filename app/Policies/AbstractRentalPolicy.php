<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bicycle;
use App\Models\Client;
use App\Support\RentalDecision;

/** Общий алгоритм проверки; наследники задают только лимит, скидку и название. */
abstract class AbstractRentalPolicy implements RentalPolicyInterface
{
    abstract public function title(): string;

    abstract public function maxActive(): int;

    abstract public function discount(): float;

    public function evaluate(Client $client, Bicycle $bike, int $activeCount): RentalDecision
    {
        if ($client->blocked) {
            return RentalDecision::deny('Клиент заблокирован: выдача невозможна');
        }

        $reason = $bike->unavailableReason();

        if ($reason !== null) {
            return RentalDecision::deny($reason);
        }

        if ($activeCount >= $this->maxActive()) {
            return RentalDecision::deny(
                sprintf('Лимит активных аренд для тарифа «%s» — %d', $this->title(), $this->maxActive())
            );
        }

        return RentalDecision::allow();
    }
}
