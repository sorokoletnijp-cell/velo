<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Rental;
use App\Notifications\RentalRemainingNotification;
use Illuminate\Console\Command;

class SendRentalRemainingNotifications extends Command
{
    protected $signature = 'rentals:notify-remaining';

    protected $description = 'Отправить пользователям письма с оставшимся сроком аренды';

    public function handle(): int
    {
        $sent = 0;

        Rental::query()
            ->active()
            ->with(['rentable', 'client.user'])
            ->orderBy('due_at')
            ->get()
            ->each(function (Rental $rental) use (&$sent): void {
                $user = $rental->client?->user;

                if ($user === null) {
                    return;
                }

                $user->notify(new RentalRemainingNotification($rental));
                $sent++;
            });

        $this->info("Отправлено уведомлений: {$sent}");

        return self::SUCCESS;
    }
}
