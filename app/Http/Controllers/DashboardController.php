<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Rental;
use App\Repositories\BicycleRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function getIndex(BicycleRepositoryInterface $bikes): View
    {
        $counts = $bikes->countsByStatus();
        $all = $bikes->all();
        $active = Rental::query()->active()->get();
        $recent = Rental::query()->with(['rentable', 'client'])->latest('started_at')->limit(8)->get();

        $stats = [
            'total' => $all->count(),
            'available' => $counts['available'],
            'rented' => $counts['rented'],
            'maintenance' => $counts['maintenance'],
            'active' => $active->count(),
            'overdue' => $active->filter(fn (Rental $rental): bool => $rental->isOverdue())->count(),
            'revenue' => (float) Rental::query()->whereNotNull('total_cost')->sum('total_cost'),
            'clients' => Client::query()->count(),
        ];

        return view('dashboard', [
            'stats' => $stats,
            'recent' => $recent,
        ]);
    }
}
