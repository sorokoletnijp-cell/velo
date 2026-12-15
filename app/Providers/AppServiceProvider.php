<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\CityBike;
use App\Models\EBike;
use App\Models\MountainBike;
use App\Models\Rental;
use App\Models\User;
use App\Observers\BicycleObserver;
use App\Observers\RentalObserver;
use App\Policies\PolicyFactory;
use App\Pricing\BaseRentCalculator;
use App\Pricing\DiscountDecorator;
use App\Pricing\LateFeeDecorator;
use App\Pricing\PriceCalculatorInterface;
use App\Repositories\BicycleRepositoryInterface;
use App\Repositories\EloquentBicycleRepository;
use App\Services\PhotoUploader;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BicycleRepositoryInterface::class, EloquentBicycleRepository::class);

        $this->app->singleton(
            PriceCalculatorInterface::class,
            fn (): PriceCalculatorInterface => new LateFeeDecorator(
                new DiscountDecorator(new BaseRentCalculator())
            ),
        );

        $this->app->singleton(PolicyFactory::class);
        $this->app->singleton(PhotoUploader::class);
    }

    public function boot(): void
    {
        Gate::define('manage-bikes', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-clients', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-rentals', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());
        Gate::define(
            'view-rental',
            fn (User $user, Rental $rental): bool => $user->isAdmin()
                || $rental->client?->user_id === $user->id,
        );

        Route::bind(
            'bicycle',
            fn (string $value) => $this->app->make(BicycleRepositoryInterface::class)->findOrFail((int) $value),
        );

        foreach ([CityBike::class, MountainBike::class, EBike::class] as $class) {
            $class::observe(BicycleObserver::class);
        }

        Rental::observe(RentalObserver::class);
    }
}
