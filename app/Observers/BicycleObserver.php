<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Bicycle;
use Illuminate\Support\Facades\Log;

/** Наблюдатель изменений модели велосипеда (события Eloquent). */
final class BicycleObserver
{
    public function created(Bicycle $bike): void
    {
        Log::info('Велосипед добавлен в каталог', [
            'id' => $bike->getKey(),
            'serial' => $bike->serial,
        ]);
    }

    public function updated(Bicycle $bike): void
    {
        if ($bike->wasChanged('status')) {
            Log::info('Статус велосипеда изменён', [
                'id' => $bike->getKey(),
                'from' => $bike->getRawOriginal('status'),
                'to' => $bike->status?->value,
            ]);
        }
    }

    public function deleted(Bicycle $bike): void
    {
        Log::info('Велосипед удалён из каталога', ['id' => $bike->getKey()]);
    }
}
