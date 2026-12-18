<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\BaseController;
use App\Http\Controllers\BicycleController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BaseController::class, 'index'])->name('home');

Route::middleware('auth')->group(function (): void {
    // Общие разделы: доступны и администратору, и обычному пользователю.
    Route::get('/dashboard', [DashboardController::class, 'getIndex'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Управление каталогом — только администратор.
    // Группа объявлена раньше /bicycles/{bicycle}, чтобы /bicycles/create не попал в show.
    Route::middleware('can:manage-bikes')->group(function (): void {
        Route::get('/bicycles/create', [BicycleController::class, 'create'])->name('bicycles.create');
        Route::post('/bicycles', [BicycleController::class, 'store'])->name('bicycles.store');
        Route::get('/bicycles/{bicycle}/edit', [BicycleController::class, 'edit'])->name('bicycles.edit');
        Route::put('/bicycles/{bicycle}', [BicycleController::class, 'update'])->name('bicycles.update');
        Route::delete('/bicycles/{bicycle}', [BicycleController::class, 'destroy'])->name('bicycles.destroy');
        Route::post('/bicycles/{bicycle}/maintenance', [BicycleController::class, 'toggleMaintenance'])
            ->name('bicycles.toggle-maintenance');
    });

    Route::get('/bicycles', [BicycleController::class, 'index'])->name('bicycles.index');
    Route::get('/bicycles/{bicycle}', [BicycleController::class, 'show'])->name('bicycles.show');

    // Клиенты полностью скрыты от обычного пользователя: список и управление — только админ.
    Route::middleware('can:manage-clients')->group(function (): void {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
        Route::post('/clients/{client}/toggle-block', [ClientController::class, 'toggleBlock'])
            ->name('clients.toggle-block');
    });

    // Оформление аренды доступно всем авторизованным:
    // администратор выбирает клиента, обычный пользователь арендует для себя.
    // /rentals/create и /rentals/remaining должны идти раньше /rentals/{rental}.
    Route::get('/rentals/create', [RentalController::class, 'create'])->name('rentals.create');
    Route::post('/rentals', [RentalController::class, 'store'])->name('rentals.store');

    Route::middleware('can:view-rental-deadlines')->group(function (): void {
        Route::get('/rentals/remaining', [RentalController::class, 'remaining'])->name('rentals.remaining');
    });

    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/{rental}', [RentalController::class, 'show'])->name('rentals.show');

    // Отмена/закрытие аренды: администратор — любую, пользователь — только свою.
    // Права проверяются Gate::define('cancel-rental') в контроллере.
    Route::post('/rentals/{rental}/return', [RentalController::class, 'returnItem'])
        ->name('rentals.return');

    Route::middleware('can:manage-users')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'update'])->name('users.role.update');
    });
});

require __DIR__.'/auth.php';
