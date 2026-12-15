<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\RentalClosed;
use Illuminate\Support\Facades\Log;

final class LogRentalClosed
{
    public function handle(RentalClosed $event): void
    {
        Log::info('Аренда закрыта', [
            'rental_id' => $event->rental->getKey(),
            'total_cost' => $event->rental->total_cost,
            'late_fee' => $event->rental->late_fee,
        ]);
    }
}
