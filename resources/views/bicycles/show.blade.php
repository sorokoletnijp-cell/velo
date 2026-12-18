@extends('layouts.app')

@section('title', $bicycle->title().' — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>{{ $bicycle->title() }}</h2>
            <p>{{ $bicycle->describe() }}</p>
        </div>
        <div class="toolbar">
            @if ($bicycle->isAvailable())
                @can('manage-rentals')
                    <a class="btn btn--primary" href="{{ route('rentals.create', ['bicycle_id' => $bicycle->id]) }}">Выдать</a>
                @else
                    @if (auth()->user()->isUser() && auth()->user()->client)
                        <a class="btn btn--primary" href="{{ route('rentals.create', ['bicycle_id' => $bicycle->id]) }}">Арендовать</a>
                    @endif
                @endcan
            @endif
            @can('manage-bikes')
                <a class="btn btn--ghost" href="{{ route('bicycles.edit', $bicycle) }}">Редактировать</a>
                <form method="POST" action="{{ route('bicycles.toggle-maintenance', $bicycle) }}">
                    @csrf
                    <button type="submit" class="btn btn--ghost">
                        {{ $bicycle->status === App\Enums\BikeStatus::Maintenance ? 'Вернуть в каталог' : 'На обслуживание' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('bicycles.destroy', $bicycle) }}" data-confirm="Удалить велосипед из каталога?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--danger">Удалить</button>
                </form>
            @endcan
        </div>
    </section>

    <div class="detail-grid">
        <div class="panel">
            <div class="photo-box">
                @if ($bicycle->photoUrl())
                    <img src="{{ $bicycle->photoUrl() }}" alt="Фотография {{ $bicycle->title() }}" class="photo" />
                @else
                    <div class="photo-placeholder">🚲</div>
                @endif
            </div>
            <div class="badges detail-badges">
                <span class="badge badge--{{ $bicycle->typeCode() }}">{{ $bicycle->typeLabel() }}</span>
                <span class="badge badge--{{ $bicycle->availabilityClass() }}">{{ $bicycle->availabilityLabel() }}</span>
            </div>
            <p class="price detail-price">{{ $bicycle->rate()->format() }}<small>/час</small></p>
            @if (! $bicycle->isAvailable())
                <p class="hint">Причина недоступности: {{ $bicycle->unavailableReason() }}</p>
            @endif
        </div>

        <div class="panel">
            <div class="panel__head">
                <h3>Характеристики</h3>
            </div>
            <ul class="specs specs--column">
                @foreach ($bicycle->specs() as $spec)
                    <li><span>{{ $spec['label'] }}</span><strong>{{ $spec['value'] }}</strong></li>
                @endforeach
            </ul>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h3>{{ auth()->user()->isAdmin() ? 'История аренд' : 'Мои аренды этого велосипеда' }}</h3>
        </div>
        @if ($rentals->isEmpty())
            <p class="empty">{{ auth()->user()->isAdmin() ? 'Велосипед ещё не выдавался.' : 'У вас пока нет аренд этого велосипеда.' }}</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Аренда</th>
                        <th>Клиент</th>
                        <th>Выдан</th>
                        <th>Срок</th>
                        <th>Возврат</th>
                        <th>Статус</th>
                        <th class="text-right">Стоимость</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($rentals as $rental)
                        @php($status = $rental->status())
                        <tr>
                            <td><a href="{{ route('rentals.show', $rental) }}">#{{ $rental->id }}</a></td>
                            <td>{{ $rental->client?->full_name ?? '—' }}</td>
                            <td>{{ $rental->started_at->format('d.m.Y H:i') }}</td>
                            <td>{{ $rental->due_at->format('d.m.Y H:i') }}</td>
                            <td>{{ $rental->returned_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            <td><span class="badge badge--{{ $status->value }}">{{ $status->label() }}</span></td>
                            <td class="text-right">{{ $rental->total_cost !== null ? number_format((float) $rental->total_cost, 0, ',', ' ').' ₽' : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
