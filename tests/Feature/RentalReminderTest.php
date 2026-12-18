<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CityBike;
use App\Models\Client;
use App\Models\Rental;
use App\Models\User;
use App\Notifications\RentalRemainingNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RentalReminderTest extends TestCase
{
    use RefreshDatabase;

    private function userWithClient(): User
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Анна Пользователь']);
        $user->client()->create([
            'full_name' => $user->name,
            'phone' => '+7 999 000-00-01',
            'tier' => 'standard',
        ]);

        return $user->load('client');
    }

    private function makeRental(Client $client, CityBike $bike, bool $returned = false): Rental
    {
        return Rental::query()->create([
            'rentable_type' => $bike::class,
            'rentable_id' => $bike->id,
            'client_id' => $client->id,
            'started_at' => now(),
            'due_at' => now()->addHours(2)->addMinutes(30),
            'returned_at' => $returned ? now() : null,
            'hourly_rate' => $bike->hourly_rate,
            'discount' => 0,
        ]);
    }

    public function test_command_sends_hourly_remaining_time_notification_to_user(): void
    {
        Notification::fake();

        $user = $this->userWithClient();
        $bike = CityBike::factory()->create();
        $rental = $this->makeRental($user->client, $bike);

        $this->artisan('rentals:notify-remaining')
            ->expectsOutput('Отправлено уведомлений: 1')
            ->assertSuccessful();

        Notification::assertSentTo(
            $user,
            RentalRemainingNotification::class,
            fn (RentalRemainingNotification $notification): bool => $notification->rental->is($rental),
        );
    }

    public function test_command_does_not_notify_returned_rentals(): void
    {
        Notification::fake();

        $user = $this->userWithClient();
        $bike = CityBike::factory()->create();
        $this->makeRental($user->client, $bike, returned: true);

        $this->artisan('rentals:notify-remaining')
            ->expectsOutput('Отправлено уведомлений: 0')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_command_skips_clients_without_user_account(): void
    {
        Notification::fake();

        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();
        $this->makeRental($client, $bike);

        $this->artisan('rentals:notify-remaining')
            ->expectsOutput('Отправлено уведомлений: 0')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_notification_mail_contains_remaining_hours(): void
    {
        $this->travelTo(now()->startOfHour());

        $user = $this->userWithClient();
        $bike = CityBike::factory()->create();
        $rental = $this->makeRental($user->client, $bike);

        $mail = (new RentalRemainingNotification($rental))->toMail($user);

        $this->assertStringContainsString('осталось 3 ч', $mail->subject);
        $this->assertStringContainsString('2 ч 30 мин', implode(' ', $mail->introLines));
        $this->assertStringContainsString('примерно 3 ч', implode(' ', $mail->introLines));
    }
}
