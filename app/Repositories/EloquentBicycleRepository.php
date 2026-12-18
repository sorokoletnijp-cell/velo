<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BikeStatus;
use App\Factories\BikeFactory;
use App\Models\Bicycle;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

final class EloquentBicycleRepository implements BicycleRepositoryInterface
{
    public function all(): Collection
    {
        return $this->search();
    }

    public function search(?string $type = null, string $query = '', string $sort = 'model'): Collection
    {
        $bikes = new Collection();

        foreach (BikeFactory::TYPES as $code => $class) {
            if ($type !== null && $type !== '' && $type !== $code) {
                continue;
            }

            $bikes = $bikes->concat($class::query()->get());
        }

        $needle = mb_strtolower(trim($query));

        if ($needle !== '') {
            $bikes = $bikes->filter(
                fn (Bicycle $bike): bool => str_contains(
                    mb_strtolower($bike->title().' '.$bike->serial),
                    $needle,
                )
            );
        }

        $sorted = match ($sort) {
            'title_desc' => $bikes->sortByDesc(fn (Bicycle $bike): string => mb_strtolower($bike->title())),
            'rate' => $bikes->sortBy(fn (Bicycle $bike): float => (float) $bike->hourly_rate),
            'rate_desc' => $bikes->sortByDesc(fn (Bicycle $bike): float => (float) $bike->hourly_rate),
            'year' => $bikes->sortByDesc(fn (Bicycle $bike): int => $bike->year),
            'year_asc' => $bikes->sortBy(fn (Bicycle $bike): int => $bike->year),
            'status' => $bikes->sortBy(
                fn (Bicycle $bike): string => ($bike->isAvailable() ? '0' : '1').' '.mb_strtolower($bike->title()),
            ),
            'type' => $bikes->sortBy(
                fn (Bicycle $bike): string => $bike->typeCode().' '.mb_strtolower($bike->title()),
            ),
            'station' => $bikes->sortBy(
                fn (Bicycle $bike): string => mb_strtolower($bike->station).' '.mb_strtolower($bike->title()),
            ),
            'serial' => $bikes->sortBy(fn (Bicycle $bike): string => mb_strtolower($bike->serial)),
            default => $bikes->sortBy(fn (Bicycle $bike): string => mb_strtolower($bike->title())),
        };

        return $sorted->values();
    }

    public function find(int $id): ?Bicycle
    {
        foreach (BikeFactory::TYPES as $class) {
            $bike = $class::query()->find($id);

            if ($bike !== null) {
                return $bike;
            }
        }

        return null;
    }

    public function findOrFail(int $id): Bicycle
    {
        return $this->find($id)
            ?? throw (new ModelNotFoundException())->setModel(Bicycle::class, [$id]);
    }

    public function save(Bicycle $bike): Bicycle
    {
        $bike->save();

        return $bike;
    }

    public function delete(Bicycle $bike): void
    {
        $bike->delete();
    }

    /** @return array{available: int, rented: int, maintenance: int} */
    public function countsByStatus(): array
    {
        $bikes = $this->all();

        return [
            'available' => $bikes->filter(fn (Bicycle $bike): bool => $bike->isAvailable())->count(),
            'rented' => $bikes->filter(fn (Bicycle $bike): bool => $bike->status === BikeStatus::Rented)->count(),
            'maintenance' => $bikes->filter(fn (Bicycle $bike): bool => $bike->status === BikeStatus::Maintenance)->count(),
        ];
    }
}
