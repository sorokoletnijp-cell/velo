<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\RentalClosed;
use App\Events\RentalOpened;
use App\Exceptions\RentalAlreadyClosedException;
use App\Exceptions\RentalRuleException;
use App\Models\Bicycle;
use App\Models\Client;
use App\Models\Rental;
use App\Policies\PolicyFactory;
use App\Pricing\PriceCalculatorInterface;
use App\Enums\BikeStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Сервис проката: выдача и возврат в транзакции с блокировкой строки
 * велосипеда, чтобы два одновременных запроса не выдали его дважды.
 */
final class RentalService
{
    public function __construct(
        private readonly PriceCalculatorInterface $prices,
        private readonly PolicyFactory $policies,
    ) {
    }

    public function issue(Client $client, Bicycle $bike, int $hours): Rental
    {
        return DB::transaction(function () use ($client, $bike, $hours): Rental {
            $lockedBike = $bike->newQuery()->lockForUpdate()->find($bike->getKey());

            if ($lockedBike === null) {
                throw (new ModelNotFoundException())->setModel($bike::class, [$bike->getKey()]);
            }

            if ($lockedBike->activeRentals()->exists()) {
                throw new RentalRuleException('Велосипед уже выдан другому клиенту');
            }

            $policy = $this->policies->forClient($client);
            $decision = $policy->evaluate($client, $lockedBike, $client->activeRentals()->count());

            if (! $decision->allowed) {
                throw new RentalRuleException($decision->reason);
            }

            $lockedBike->markAsRented();
            $lockedBike->save();

            $startedAt = CarbonImmutable::now();

            $rental = Rental::query()->create([
                'rentable_type' => $lockedBike::class,
                'rentable_id' => $lockedBike->getKey(),
                'client_id' => $client->getKey(),
                'started_at' => $startedAt,
                'due_at' => $startedAt->addHours($hours),
                'hourly_rate' => $lockedBike->hourly_rate,
                'discount' => $policy->discount(),
            ]);

            event(new RentalOpened($rental));

            return $rental->load(['rentable', 'client']);
        });
    }

    public function returnItem(Rental $rental): Rental
    {
        return DB::transaction(function () use ($rental): Rental {
            $locked = Rental::query()
                ->with(['rentable', 'client'])
                ->lockForUpdate()
                ->find($rental->getKey());

            if ($locked === null) {
                throw (new ModelNotFoundException())->setModel(Rental::class, [$rental->getKey()]);
            }

            if (! $locked->isActive()) {
                throw new RentalAlreadyClosedException('Аренда уже закрыта');
            }

            $at = CarbonImmutable::now();
            $price = $this->prices->quote($locked, $at);

            $locked->returned_at = $at;
            $locked->late_fee = $price->lateFee->toRubles();
            $locked->total_cost = $price->total->toRubles();
            $locked->save();

            $bike = $locked->rentable;

            if ($bike instanceof Bicycle && $bike->status === BikeStatus::Rented) {
                $bike->markAsAvailable();
                $bike->save();
            }

            event(new RentalClosed($locked));

            return $locked;
        });
    }
}
