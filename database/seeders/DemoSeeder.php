<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Factories\BikeFactory;
use App\Models\CityBike;
use App\Models\Client;
use App\Models\EBike;
use App\Models\MountainBike;
use App\Models\Rental;
use App\Models\User;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Client::query()->exists()) {
            return;
        }

        $clients = [
            ['full_name' => 'Анна Смирнова', 'phone' => '+7 999 123-45-67', 'tier' => 'standard'],
            ['full_name' => 'Пётр Ковалёв', 'phone' => '+7 999 222-33-44', 'tier' => 'vip'],
            ['full_name' => 'Ирина Логинова', 'phone' => '+7 999 555-66-77', 'tier' => 'standard'],
            ['full_name' => 'Олег Дрозд', 'phone' => '+7 999 888-99-00', 'tier' => 'vip'],
        ];

        foreach ($clients as $client) {
            Client::query()->create($client);
        }

        // Демо-пользователь привязывается к клиенту Анне Смирновой,
        // чтобы у него была своя история аренд.
        $account = User::query()->where('email', 'user@velorent.test')->first();

        if ($account !== null) {
            $anna = Client::query()->where('phone', '+7 999 123-45-67')->first();
            if ($anna !== null) {
                $account->client()->save($anna);
            }
        }

        $bikes = [
            ['type' => 'city', 'serial' => 'VLR-1001', 'brand' => 'Stels', 'model' => 'Navigator 700', 'year' => 2023, 'station' => 'Пункт «Парк Победы»', 'hourly_rate' => 250, 'speeds' => 21, 'has_basket' => true],
            ['type' => 'city', 'serial' => 'VLR-1002', 'brand' => 'Forward', 'model' => 'Apache 27.5', 'year' => 2022, 'station' => 'Пункт «Набережная»', 'hourly_rate' => 220, 'speeds' => 7, 'has_basket' => true],
            ['type' => 'mountain', 'serial' => 'VLR-2001', 'brand' => 'Trek', 'model' => 'Marlin 5', 'year' => 2024, 'station' => 'Пункт «Парк Победы»', 'hourly_rate' => 400, 'suspension' => 'hardtail', 'wheel_size' => 29],
            ['type' => 'mountain', 'serial' => 'VLR-2002', 'brand' => 'Merida', 'model' => 'Big Nine 100', 'year' => 2021, 'station' => 'Пункт «Набережная»', 'hourly_rate' => 380, 'suspension' => 'hardtail', 'wheel_size' => 29],
            ['type' => 'e_bike', 'serial' => 'VLR-3001', 'brand' => 'Aventon', 'model' => 'Level.2', 'year' => 2025, 'station' => 'Пункт «Парк Победы»', 'hourly_rate' => 650, 'battery_level' => 85, 'range_km' => 60],
            ['type' => 'e_bike', 'serial' => 'VLR-3002', 'brand' => 'Shulz', 'model' => 'E-Goa', 'year' => 2024, 'station' => 'Пункт «Набережная»', 'hourly_rate' => 550, 'battery_level' => 12, 'range_km' => 45],
            ['type' => 'city', 'serial' => 'VLR-1003', 'brand' => 'GT', 'model' => 'Aggressor Comp', 'year' => 2020, 'station' => 'Пункт «Парк Победы»', 'hourly_rate' => 300, 'speeds' => 24, 'has_basket' => false],
            ['type' => 'mountain', 'serial' => 'VLR-2003', 'brand' => 'Scott', 'model' => 'Aspect 970', 'year' => 2019, 'station' => 'Пункт «Парк Победы»', 'hourly_rate' => 350, 'suspension' => 'rigid', 'wheel_size' => 27.5, 'status' => 'maintenance'],
        ];

        foreach ($bikes as $bike) {
            BikeFactory::create($bike);
        }

        $service = app(RentalService::class);
        $anna = Client::query()->where('phone', '+7 999 123-45-67')->firstOrFail();
        $petr = Client::query()->where('phone', '+7 999 222-33-44')->firstOrFail();
        $irina = Client::query()->where('phone', '+7 999 555-66-77')->firstOrFail();

        $trek = MountainBike::query()->where('serial', 'VLR-2001')->firstOrFail();
        $aventon = EBike::query()->where('serial', 'VLR-3001')->firstOrFail();
        $stels = CityBike::query()->where('serial', 'VLR-1001')->firstOrFail();

        $service->issue($anna, $trek, 4);
        $service->issue($petr, $aventon, 2);

        $startedAt = CarbonImmutable::now()->subDays(3);
        $closed = Rental::query()->create([
            'rentable_type' => $stels::class,
            'rentable_id' => $stels->getKey(),
            'client_id' => $irina->getKey(),
            'started_at' => $startedAt,
            'due_at' => $startedAt->addHours(2),
            'returned_at' => $startedAt->addHours(3),
            'hourly_rate' => $stels->hourly_rate,
            'discount' => 0,
            'late_fee' => 375,
            'total_cost' => 1125,
        ]);

        unset($closed);
    }
}
