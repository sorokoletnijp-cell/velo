<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Bicycle;
use Illuminate\Support\Collection;

/** Репозиторий объединяет три таблицы типов велосипедов в одну коллекцию. */
interface BicycleRepositoryInterface
{
    public function all(): Collection;

    public function search(?string $type = null, string $query = '', string $sort = 'model'): Collection;

    public function find(int $id): ?Bicycle;

    public function findOrFail(int $id): Bicycle;

    public function save(Bicycle $bike): Bicycle;

    public function delete(Bicycle $bike): void;

    /** @return array{available: int, rented: int, maintenance: int} */
    public function countsByStatus(): array;
}
