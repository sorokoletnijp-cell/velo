<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BikeStatus;
use App\Exceptions\RentalException;
use App\Factories\BikeFactory;
use App\Http\Requests\StoreBicycleRequest;
use App\Http\Requests\UpdateBicycleRequest;
use App\Models\Bicycle;
use App\Models\MountainBike;
use App\Repositories\BicycleRepositoryInterface;
use App\Services\PhotoUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BicycleController extends Controller
{
    public function __construct(private readonly BicycleRepositoryInterface $bikes)
    {
    }

    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();
        $query = $request->string('q')->toString();
        $sort = $request->string('sort')->toString() ?: 'model';

        return view('bicycles.index', [
            'bikes' => $this->bikes->search($type ?: null, $query, $sort),
            'types' => BikeFactory::typeLabels(),
            'filters' => ['type' => $type, 'q' => $query, 'sort' => $sort],
        ]);
    }

    public function create(): View
    {
        return view('bicycles.form', [
            'bicycle' => null,
            'types' => BikeFactory::typeLabels(),
            'suspensions' => MountainBike::SUSPENSIONS,
            'wheels' => ['26', '27.5', '29'],
        ]);
    }

    public function store(StoreBicycleRequest $request, PhotoUploader $photos): RedirectResponse
    {
        $data = $request->validated();
        unset($data['photo']);

        if (($data['type'] ?? '') === 'city') {
            $data['has_basket'] = $request->boolean('has_basket');
        }

        $data['photo_path'] = $photos->replace($request->file('photo'));

        $bike = BikeFactory::create($data);

        return redirect()->route('bicycles.show', $bike)->with('success', 'Велосипед добавлен в каталог.');
    }

    public function show(Request $request, Bicycle $bicycle): View
    {
        $rentals = $bicycle->rentals()->with('client')->orderByDesc('started_at');

        // История аренд конкретного велосипеда тоже не должна раскрывать чужих клиентов.
        if (! $request->user()->isAdmin()) {
            $rentals->where('client_id', $request->user()->client?->id ?? 0);
        }

        return view('bicycles.show', [
            'bicycle' => $bicycle,
            'rentals' => $rentals->get(),
        ]);
    }

    public function edit(Bicycle $bicycle): View
    {
        return view('bicycles.form', [
            'bicycle' => $bicycle,
            'types' => BikeFactory::typeLabels(),
            'suspensions' => MountainBike::SUSPENSIONS,
            'wheels' => ['26', '27.5', '29'],
        ]);
    }

    public function update(UpdateBicycleRequest $request, Bicycle $bicycle, PhotoUploader $photos): RedirectResponse
    {
        $data = $request->validated();
        unset($data['photo']);

        if ($bicycle->typeCode() === 'city') {
            $data['has_basket'] = $request->boolean('has_basket');
        }

        $data['photo_path'] = $photos->replace($request->file('photo'), $bicycle->photo_path);

        $bicycle = BikeFactory::update($bicycle, $data);

        return redirect()->route('bicycles.show', $bicycle)->with('success', 'Данные велосипеда обновлены.');
    }

    public function toggleMaintenance(Bicycle $bicycle): RedirectResponse
    {
        try {
            if ($bicycle->status === BikeStatus::Maintenance) {
                $bicycle->returnFromMaintenance();
            } else {
                $bicycle->markAsMaintenance();
            }
        } catch (RentalException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $bicycle->save();

        return back()->with('success', 'Статус велосипеда изменён.');
    }

    public function destroy(Bicycle $bicycle, PhotoUploader $photos): RedirectResponse
    {
        Gate::authorize('manage-bikes');

        if ($bicycle->activeRentals()->exists()) {
            return back()->with('error', 'Нельзя удалить велосипед: он выдан по активной аренде.');
        }

        $photos->delete($bicycle->photo_path);
        $this->bikes->delete($bicycle);

        return redirect()->route('bicycles.index')->with('success', 'Велосипед удалён из каталога.');
    }
}
