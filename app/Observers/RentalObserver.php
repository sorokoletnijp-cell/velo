<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Rental;
use Illuminate\Support\Facades\Log;

/** Наблюдатель модели аренды: фиксирует создание и закрытие. */
final class RentalObserver
{
    public function created(Rental $rental): void
    {
        Log::info('Создана аренда', [
            'id' => $rental->getKey(),
            'client_id' => $rental->client_id,
            'bike' => $rental->rentable?->title(),
        ]);
    }

    public function updated(Rental $rental): void
    {
        if ($rental->wasChanged('returned_at') && $rental->returned_at !== null) {
            Log::info('Аренда возвращена', [
                'id' => $rental->getKey(),
                'total_cost' => $rental->total_cost,
            ]);
        }
    }
}
