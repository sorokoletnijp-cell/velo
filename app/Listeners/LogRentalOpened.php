<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\RentalOpened;
use Illuminate\Support\Facades\Log;

final class LogRentalOpened
{
    public function handle(RentalOpened $event): void
    {
        Log::info('Аренда открыта', [
            'rental_id' => $event->rental->getKey(),
            'bike' => $event->rental->rentable?->title(),
            'client' => $event->rental->client?->full_name,
        ]);
    }
}
