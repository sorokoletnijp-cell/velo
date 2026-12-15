<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use App\Models\Client;
use App\Models\MountainBike;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BicycleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function actingAsUser(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
    }

    /** @return array<string, mixed> */
    private function cityPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'city',
            'serial' => 'VLR-7777',
            'brand' => 'Stels',
            'model' => 'Navigator 700',
            'year' => 2024,
            'station' => 'Пункт «Парк Победы»',
            'hourly_rate' => 250,
            'speeds' => 21,
            'has_basket' => 1,
        ], $overrides);
    }

    public function test_catalogue_is_visible_to_staff(): void
    {
        $this->actingAsUser();
        CityBike::factory()->create(['brand' => 'Stels', 'model' => 'Navigator 700']);

        $this->get(route('bicycles.index'))
            ->assertOk()
            ->assertSee('Каталог проката')
            ->assertSee('Navigator 700');
    }

    public function test_create_page_loads(): void
    {
        $this->actingAsAdmin();

        $this->get(route('bicycles.create'))->assertOk()->assertSee('Новый велосипед');
    }

    public function test_staff_can_create_city_bike(): void
    {
        $this->actingAsAdmin();

        $response = $this->post(route('bicycles.store'), $this->cityPayload());

        $response->assertRedirect();
        $this->assertDatabaseHas('city_bikes', [
            'serial' => 'VLR-7777',
            'brand' => 'Stels',
            'status' => BikeStatus::Available->value,
            'has_basket' => true,
        ]);
    }

    public function test_staff_can_create_mountain_bike(): void
    {
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), [
            'type' => 'mountain',
            'serial' => 'MTB-7777',
            'brand' => 'Trek',
            'model' => 'Marlin 5',
            'year' => 2024,
            'station' => 'Пункт «Набережная»',
            'hourly_rate' => 400,
            'suspension' => 'hardtail',
            'wheel_size' => '29',
        ])->assertRedirect();

        $this->assertDatabaseHas('mountain_bikes', [
            'serial' => 'MTB-7777',
            'suspension' => 'hardtail',
        ]);
    }

    public function test_staff_can_create_ebike(): void
    {
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), [
            'type' => 'e_bike',
            'serial' => 'EBK-7777',
            'brand' => 'Aventon',
            'model' => 'Level.2',
            'year' => 2025,
            'station' => 'Пункт «Парк Победы»',
            'hourly_rate' => 650,
            'battery_level' => 85,
            'range_km' => 60,
        ])->assertRedirect();

        $this->assertDatabaseHas('ebikes', ['serial' => 'EBK-7777', 'battery_level' => 85]);
    }

    public function test_empty_brand_fails_validation(): void
    {
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), $this->cityPayload(['brand' => '']))
            ->assertSessionHasErrors('brand');

        $this->assertDatabaseCount('city_bikes', 0);
    }

    public function test_out_of_range_year_fails_validation(): void
    {
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), $this->cityPayload(['year' => 1989]))
            ->assertSessionHasErrors('year');
    }

    public function test_duplicate_serial_across_bike_tables_fails_validation(): void
    {
        $this->actingAsAdmin();
        MountainBike::factory()->create(['serial' => 'VLR-5000']);

        $this->post(route('bicycles.store'), $this->cityPayload(['serial' => 'VLR-5000']))
            ->assertSessionHasErrors('serial');

        $this->assertDatabaseCount('city_bikes', 0);
    }

    public function test_type_specific_fields_are_required(): void
    {
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), [
            'type' => 'mountain',
            'serial' => 'MTB-8888',
            'brand' => 'Trek',
            'model' => 'Marlin 5',
            'year' => 2024,
            'station' => 'Пункт «Набережная»',
            'hourly_rate' => 400,
        ])->assertSessionHasErrors(['suspension', 'wheel_size']);
    }

    public function test_staff_can_update_bike(): void
    {
        $this->actingAsAdmin();
        $bike = CityBike::factory()->create();

        $this->put(route('bicycles.update', $bike), $this->cityPayload([
            'serial' => $bike->serial,
            'brand' => 'Forward',
            'model' => 'Apache',
            'hourly_rate' => 280,
        ]))->assertRedirect(route('bicycles.show', $bike));

        $this->assertDatabaseHas('city_bikes', [
            'id' => $bike->id,
            'brand' => 'Forward',
            'hourly_rate' => 280,
        ]);
    }

    public function test_bike_photo_can_be_uploaded(): void
    {
        Storage::fake('bikes');
        $this->actingAsAdmin();

        $this->post(route('bicycles.store'), $this->cityPayload([
            'photo' => UploadedFile::fake()->image('bike.jpg'),
        ]))->assertRedirect();

        $bike = CityBike::query()->where('serial', 'VLR-7777')->firstOrFail();
        $this->assertNotNull($bike->photo_path);
        Storage::disk('bikes')->assertExists($bike->photo_path);
    }

    public function test_admin_can_delete_free_bike(): void
    {
        $this->actingAsAdmin();
        $bike = CityBike::factory()->create();

        $this->delete(route('bicycles.destroy', $bike))
            ->assertRedirect(route('bicycles.index'));

        $this->assertDatabaseMissing('city_bikes', ['id' => $bike->id]);
    }

    public function test_regular_user_cannot_delete_bike(): void
    {
        $this->actingAsUser();
        $bike = CityBike::factory()->create();

        $this->delete(route('bicycles.destroy', $bike))->assertForbidden();

        $this->assertDatabaseHas('city_bikes', ['id' => $bike->id]);
    }

    public function test_bike_with_active_rental_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $bike = CityBike::factory()->create(['status' => BikeStatus::Rented]);
        $client = Client::factory()->create();

        Rental::query()->create([
            'rentable_type' => $bike::class,
            'rentable_id' => $bike->id,
            'client_id' => $client->id,
            'started_at' => now(),
            'due_at' => now()->addHours(2),
            'hourly_rate' => $bike->hourly_rate,
            'discount' => 0,
        ]);

        $this->from(route('bicycles.show', $bike))
            ->delete(route('bicycles.destroy', $bike))
            ->assertRedirect(route('bicycles.show', $bike))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('city_bikes', ['id' => $bike->id]);
    }

    public function test_bike_can_be_sent_to_maintenance_and_back(): void
    {
        $this->actingAsAdmin();
        $bike = CityBike::factory()->create();

        $this->post(route('bicycles.toggle-maintenance', $bike))->assertRedirect();
        $this->assertDatabaseHas('city_bikes', [
            'id' => $bike->id,
            'status' => BikeStatus::Maintenance->value,
        ]);

        $this->post(route('bicycles.toggle-maintenance', $bike))->assertRedirect();
        $this->assertDatabaseHas('city_bikes', [
            'id' => $bike->id,
            'status' => BikeStatus::Available->value,
        ]);
    }
}
