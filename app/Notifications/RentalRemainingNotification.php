<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RentalRemainingNotification extends Notification
{
    use Queueable;

    public function __construct(public Rental $rental)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $rental = $this->rental->loadMissing(['rentable', 'client']);

        $bike = $rental->rentable?->title() ?? 'Велосипед';
        $client = $rental->client?->full_name ?? 'пользователь';
        $dueAt = $rental->due_at->format('d.m.Y H:i');
        $remaining = $rental->remainingLabel();

        $subject = $rental->isOverdue()
            ? "Аренда #{$rental->id}: срок возврата истёк"
            : "Аренда #{$rental->id}: осталось {$rental->remainingHours()} ч";

        $message = (new MailMessage())
            ->subject($subject)
            ->greeting("Здравствуйте, {$client}!")
            ->line("Ваша аренда велосипеда «{$bike}» (#{$rental->id}).")
            ->line("Срок возврата: {$dueAt}.");

        if ($rental->isOverdue()) {
            $message->line("{$remaining}. Пожалуйста, верните велосипед как можно скорее.");
        } else {
            $message->line("До возврата осталось: {$remaining} (примерно {$rental->remainingHours()} ч).");
        }

        return $message
            ->action('Открыть аренду', route('rentals.show', $rental))
            ->line('Письмо отправляется каждый час, пока аренда активна.');
    }
}
