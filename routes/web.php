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
    Route::get('/dashboard', [DashboardController::class, 'getIndex'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('bicycles', BicycleController::class);
    Route::post('/bicycles/{bicycle}/maintenance', [BicycleController::class, 'toggleMaintenance'])
        ->name('bicycles.toggle-maintenance');

    Route::resource('clients', ClientController::class)->except(['show']);
    Route::post('/clients/{client}/toggle-block', [ClientController::class, 'toggleBlock'])
        ->name('clients.toggle-block');

    Route::resource('rentals', RentalController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/rentals/{rental}/return', [RentalController::class, 'returnItem'])
        ->name('rentals.return');

    Route::middleware('can:manage-users')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    });
});

require __DIR__.'/auth.php';
