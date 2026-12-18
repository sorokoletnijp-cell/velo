<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\RentalException;
use App\Http\Requests\StoreRentalRequest;
use App\Models\Bicycle;
use App\Models\Client;
use App\Models\Rental;
use App\Policies\PolicyFactory;
use App\Pricing\PriceCalculatorInterface;
use App\Repositories\BicycleRepositoryInterface;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function __construct(
        private readonly BicycleRepositoryInterface $bikes,
        private readonly PriceCalculatorInterface $prices,
        private readonly PolicyFactory $policies,
        private readonly RentalService $rentals,
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $query = Rental::query()->with(['rentable', 'client']);

        // Обычный пользователь видит только аренды своего клиентского профиля.
        if (! $request->user()->isAdmin()) {
            $query->where('client_id', $request->user()->client?->id ?? 0);
        }

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'overdue') {
            $query->overdue();
        } elseif ($status === 'closed') {
            $query->whereNotNull('returned_at');
        }

        $rentals = $query->orderByDesc('started_at')->orderByDesc('id')->get();
        $at = now();

        return view('rentals.index', [
            'rentals' => $rentals,
            'prices' => $rentals->mapWithKeys(fn (Rental $rental) => [$rental->id => $this->prices->quote($rental, $at)]),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        if ($isAdmin) {
            $clients = Client::query()->withCount('activeRentals')->orderBy('full_name')->get();
            $selectedClient = $request->integer('client_id');
        } elseif ($user->isUser()) {
            // Арендовать для себя может только обычный пользователь.
            $client = $user->client;
            abort_if($client === null, 403, 'Для самостоятельной аренды нужен клиентский профиль.');

            $client->loadCount('activeRentals');
            $clients = collect([$client]);
            $selectedClient = $client->id;
        } else {
            abort(403, 'Самостоятельная аренда доступна только обычному пользователю.');
        }

        return view('rentals.create', [
            'bikes' => $this->bikes->search()->filter(fn (Bicycle $bike): bool => $bike->isAvailable())->values(),
            'clients' => $clients,
            'limits' => $clients->mapWithKeys(fn (Client $client) => [$client->id => $this->policies->forClient($client)->maxActive()]),
            'discounts' => $clients->mapWithKeys(fn (Client $client) => [$client->id => $this->policies->forClient($client)->discount()]),
            'selectedBike' => $request->integer('bicycle_id'),
            'selectedClient' => $selectedClient,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreRentalRequest $request): RedirectResponse
    {
        $user = $request->user();
        $bike = $this->bikes->findOrFail($request->integer('bicycle_id'));

        if ($user->isAdmin()) {
            $client = Client::query()->findOrFail($request->integer('client_id'));
        } elseif ($user->isUser()) {
            // client_id из запроса игнорируется: пользователь арендует только на себя.
            $client = $user->client;
            abort_if($client === null, 403, 'Для самостоятельной аренды нужен клиентский профиль.');
        } else {
            abort(403, 'Самостоятельная аренда доступна только обычному пользователю.');
        }

        try {
            $rental = $this->rentals->issue($client, $bike, $request->integer('hours'));
        } catch (RentalException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('rentals.show', $rental)->with('success', 'Аренда оформлена.');
    }

    public function remaining(): View
    {
        Gate::authorize('view-rental-deadlines');

        return view('rentals.remaining', [
            'rentals' => Rental::query()
                ->active()
                ->with(['rentable', 'client.user'])
                ->orderBy('due_at')
                ->get(),
        ]);
    }

    public function show(Request $request, Rental $rental): View
    {
        Gate::authorize('view-rental', $rental);

        $rental->load(['rentable', 'client']);

        return view('rentals.show', [
            'rental' => $rental,
            'price' => $this->prices->quote($rental, now()),
        ]);
    }

    public function returnItem(Rental $rental): RedirectResponse
    {
        Gate::authorize('cancel-rental', $rental);

        try {
            $closed = $this->rentals->returnItem($rental);
        } catch (RentalException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('rentals.show', $closed)->with('success', 'Аренда закрыта. Стоимость: '.$closed->total_cost.' ₽.');
    }
}
