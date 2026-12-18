<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use App\Models\MountainBike;
use App\Models\User;
use App\Repositories\BicycleRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSortingTest extends TestCase
{
    use RefreshDatabase;

    private function seedBikes(): void
    {
        CityBike::factory()->create([
            'brand' => 'Test', 'serial' => 'ZZZ', 'model' => 'Alpha', 'year' => 2020, 'station' => 'C',
            'hourly_rate' => 300, 'status' => BikeStatus::Available,
        ]);
        CityBike::factory()->create([
            'brand' => 'Test', 'serial' => 'AAA', 'model' => 'Beta', 'year' => 2024, 'station' => 'A',
            'hourly_rate' => 100, 'status' => BikeStatus::Rented,
        ]);
        CityBike::factory()->create([
            'brand' => 'Test', 'serial' => 'MMM', 'model' => 'Gamma', 'year' => 2022, 'station' => 'B',
            'hourly_rate' => 200, 'status' => BikeStatus::Maintenance,
        ]);
        MountainBike::factory()->create([
            'brand' => 'Test', 'serial' => 'BBB', 'model' => 'Delta', 'year' => 2023, 'station' => 'D',
            'hourly_rate' => 400, 'status' => BikeStatus::Available,
        ]);
    }

    public function test_catalog_supports_extended_sorting_options(): void
    {
        $this->seedBikes();

        $repository = app(BicycleRepositoryInterface::class);

        $expected = [
            'model' => ['Alpha', 'Beta', 'Delta', 'Gamma'],
            'title_desc' => ['Gamma', 'Delta', 'Beta', 'Alpha'],
            'rate' => ['Beta', 'Gamma', 'Alpha', 'Delta'],
            'rate_desc' => ['Delta', 'Alpha', 'Gamma', 'Beta'],
            'year' => ['Beta', 'Delta', 'Gamma', 'Alpha'],
            'year_asc' => ['Alpha', 'Gamma', 'Delta', 'Beta'],
            'status' => ['Alpha', 'Delta', 'Beta', 'Gamma'],
            'type' => ['Alpha', 'Beta', 'Gamma', 'Delta'],
            'station' => ['Beta', 'Gamma', 'Alpha', 'Delta'],
            'serial' => ['Beta', 'Delta', 'Gamma', 'Alpha'],
        ];

        foreach ($expected as $sort => $models) {
            $this->assertSame(
                $models,
                $repository->search(null, '', $sort)->pluck('model')->all(),
                "Неправильная сортировка: {$sort}",
            );
        }
    }

    public function test_sort_query_parameter_is_applied_to_catalog_page(): void
    {
        $this->seedBikes();
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('bicycles.index', ['sort' => 'title_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Gamma', 'Delta', 'Beta', 'Alpha']);
    }
}
