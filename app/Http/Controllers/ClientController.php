<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Policies\PolicyFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request, PolicyFactory $policies): View
    {
        $query = trim($request->string('q')->toString());

        $clients = Client::query()
            ->withCount('activeRentals')
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($sub) use ($query): void {
                    $sub->where('full_name', 'like', '%'.$query.'%')
                        ->orWhere('phone', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('full_name')
            ->get();

        return view('clients.index', [
            'clients' => $clients,
            'limits' => $clients->mapWithKeys(fn (Client $client) => [$client->id => $policies->forClient($client)->maxActive()]),
            'query' => $query,
        ]);
    }

    public function create(): View
    {
        return view('clients.form', ['client' => null]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        Client::query()->create($request->validated());

        return redirect()->route('clients.index')->with('success', 'Клиент зарегистрирован.');
    }

    public function edit(Client $client): View
    {
        return view('clients.form', ['client' => $client]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('clients.index')->with('success', 'Данные клиента обновлены.');
    }

    public function toggleBlock(Client $client): RedirectResponse
    {
        $client->blocked = ! $client->blocked;
        $client->save();

        return back()->with('success', $client->blocked ? 'Клиент заблокирован.' : 'Клиент разблокирован.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('manage-clients');

        if ($client->activeRentals()->exists()) {
            return back()->with('error', 'Нельзя удалить клиента: у него есть активные аренды.');
        }

        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Клиент удалён.');
    }
}
