<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Rental;
use App\Repositories\BicycleRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function getIndex(Request $request, BicycleRepositoryInterface $bikes): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $counts = $bikes->countsByStatus();
        $all = $bikes->all();

        $rentalQuery = Rental::query();

        if (! $isAdmin) {
            $rentalQuery->where('client_id', $user->client?->id ?? 0);
        }

        $active = (clone $rentalQuery)->active()->get();
        $recent = (clone $rentalQuery)
            ->with(['rentable', 'client'])
            ->latest('started_at')
            ->limit(8)
            ->get();

        $stats = [
            'total' => $all->count(),
            'available' => $counts['available'],
            'rented' => $counts['rented'],
            'maintenance' => $counts['maintenance'],
            'active' => $active->count(),
            'overdue' => $active->filter(fn (Rental $rental): bool => $rental->isOverdue())->count(),
            'revenue' => (float) (clone $rentalQuery)->whereNotNull('total_cost')->sum('total_cost'),
            'clients' => $isAdmin ? Client::query()->count() : 0,
        ];

        return view('dashboard', [
            'stats' => $stats,
            'recent' => $recent,
            'isAdmin' => $isAdmin,
        ]);
    }
}
