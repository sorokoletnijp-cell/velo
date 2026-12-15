<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use App\Models\Client;
use App\Models\EBike;
use App\Policies\PolicyFactory;
use App\Policies\StandardPolicy;
use App\Policies\VipPolicy;
use Tests\TestCase;

class RentalPolicyTest extends TestCase
{
    private function bike(array $attributes = []): CityBike
    {
        return new CityBike(array_merge([
            'serial' => 'VLR-1001',
            'brand' => 'Stels',
            'model' => 'Navigator 700',
            'year' => 2023,
            'station' => 'Пункт «Парк Победы»',
            'hourly_rate' => 250,
            'status' => BikeStatus::Available,
        ], $attributes));
    }

    private function client(array $attributes = []): Client
    {
        return new Client(array_merge([
            'full_name' => 'Анна Смирнова',
            'phone' => '+7 999 123-45-67',
            'tier' => 'standard',
            'blocked' => false,
        ], $attributes));
    }

    public function test_standard_policy_allows_two_active_rentals(): void
    {
        $policy = new StandardPolicy();

        $this->assertTrue($policy->evaluate($this->client(), $this->bike(), 1)->allowed);

        $decision = $policy->evaluate($this->client(), $this->bike(), 2);

        $this->assertFalse($decision->allowed);
        $this->assertStringContainsString('Стандарт', $decision->reason);
    }

    public function test_vip_policy_has_four_rentals_and_discount(): void
    {
        $policy = new VipPolicy();

        $this->assertTrue($policy->evaluate($this->client(['tier' => 'vip']), $this->bike(), 3)->allowed);
        $this->assertFalse($policy->evaluate($this->client(['tier' => 'vip']), $this->bike(), 4)->allowed);
        $this->assertSame(0.10, $policy->discount());
    }

    public function test_blocked_client_is_denied(): void
    {
        $decision = (new StandardPolicy())->evaluate($this->client(['blocked' => true]), $this->bike(), 0);

        $this->assertFalse($decision->allowed);
        $this->assertStringContainsString('заблокирован', $decision->reason);
    }

    public function test_rented_bike_is_denied(): void
    {
        $decision = (new StandardPolicy())->evaluate($this->client(), $this->bike(['status' => BikeStatus::Rented]), 0);

        $this->assertFalse($decision->allowed);
        $this->assertStringContainsString('выдан', $decision->reason);
    }

    public function test_low_battery_ebike_is_denied(): void
    {
        $bike = new EBike([
            'serial' => 'VLR-3001',
            'brand' => 'Shulz',
            'model' => 'E-Goa',
            'year' => 2024,
            'station' => 'Пункт «Набережная»',
            'hourly_rate' => 550,
            'status' => BikeStatus::Available,
            'battery_level' => 12,
            'range_km' => 45,
        ]);

        $decision = (new StandardPolicy())->evaluate($this->client(), $bike, 0);

        $this->assertFalse($decision->allowed);
        $this->assertStringContainsString('12%', $decision->reason);
    }

    public function test_factory_selects_policy_by_tier(): void
    {
        $factory = new PolicyFactory();

        $this->assertInstanceOf(StandardPolicy::class, $factory->forClient($this->client()));
        $this->assertInstanceOf(VipPolicy::class, $factory->forClient($this->client(['tier' => 'vip'])));
    }
}
