@extends('layouts.app')

@section('title', 'Аренды — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>{{ auth()->user()->isAdmin() ? 'Аренды' : 'Мои аренды' }}</h2>
            <p>
                @if (auth()->user()->isAdmin())
                    Возврат закрывает аренду и рассчитывает стоимость: часы по ставке, VIP — со скидкой, просрочка — с пенёй 1,5 ставки.
                @else
                    Здесь показана только история ваших аренд. Вы можете арендовать велосипед из каталога и отменить свою активную аренду.
                @endif
            </p>
        </div>
        <div class="toolbar">
            <div class="chips">
                <a class="chip {{ $status === '' ? 'is-active' : '' }}" href="{{ route('rentals.index') }}">Все</a>
                <a class="chip {{ $status === 'active' ? 'is-active' : '' }}" href="{{ route('rentals.index', ['status' => 'active']) }}">Активные</a>
                <a class="chip {{ $status === 'overdue' ? 'is-active' : '' }}" href="{{ route('rentals.index', ['status' => 'overdue']) }}">Просроченные</a>
                <a class="chip {{ $status === 'closed' ? 'is-active' : '' }}" href="{{ route('rentals.index', ['status' => 'closed']) }}">Завершённые</a>
            </div>
            @can('manage-rentals')
                <a class="btn btn--primary" href="{{ route('rentals.create') }}">+ Оформить аренду</a>
            @else
                @if (auth()->user()->isUser() && auth()->user()->client)
                    <a class="btn btn--primary" href="{{ route('rentals.create') }}">Арендовать велосипед</a>
                @endif
            @endcan
        </div>
    </section>

    @if ($rentals->isEmpty())
        <div class="state">
            <div class="state__icon">📄</div>
            <h3>Аренд нет</h3>
            <p>{{ auth()->user()->isAdmin() ? 'Аренды оформляет и закрывает администратор.' : 'У вас пока нет аренд.' }}</p>
            <a class="btn btn--ghost" href="{{ route('bicycles.index') }}">Перейти в каталог</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Велосипед</th>
                    <th>Клиент</th>
                    <th>Выдан</th>
                    <th>Срок возврата</th>
                    <th>Осталось</th>
                    <th>Статус</th>
                    <th class="text-right">Стоимость</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($rentals as $rental)
                    @php($rentalStatus = $rental->status())
                    @php($price = $prices[$rental->id])
                    <tr class="{{ $rentalStatus === App\Enums\RentalStatus::Overdue ? 'row--overdue' : '' }}">
                        <td>
                            <a href="{{ route('rentals.show', $rental) }}"><strong>{{ $rental->rentable?->title() ?? '—' }}</strong></a>
                            <div class="rental__sub">#{{ $rental->id }} · {{ number_format((float) $rental->hourly_rate, 0, ',', ' ') }} ₽/час @if ((float) $rental->discount > 0)· −{{ (int) round((float) $rental->discount * 100) }}%@endif</div>
                        </td>
                        <td>{{ $rental->client?->full_name ?? '—' }}</td>
                        <td>{{ $rental->started_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $rental->due_at->format('d.m.Y H:i') }}</td>
                        <td>
                            @if ($rental->isActive())
                                <span class="{{ $rental->isOverdue() ? 'text-danger' : '' }}">{{ $rental->remainingLabel() }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td><span class="badge badge--{{ $rentalStatus->value }}">{{ $rentalStatus->label() }}</span></td>
                        <td class="text-right">
                            {{ $price->total->format() }}
                            <div class="rental__sub">{{ $rental->isActive() ? 'предварительно' : 'итог' }}</div>
                            @if ($price->lateFee->isZero() === false)
                                <div class="rental__sub text-danger">пеня {{ $price->lateFee->format() }}</div>
                            @endif
                        </td>
                        <td class="text-right">
                            <a class="btn btn--ghost btn--sm" href="{{ route('rentals.show', $rental) }}">Открыть</a>
                            @if ($rental->isActive())
                                @can('cancel-rental', $rental)
                                    <form method="POST" action="{{ route('rentals.return', $rental) }}" style="display:inline" data-confirm="Закрыть аренду и рассчитать стоимость?">
                                        @csrf
                                        <button type="submit" class="btn btn--primary btn--sm">
                                            {{ auth()->user()->isAdmin() ? 'Закрыть аренду' : 'Отменить аренду' }}
                                        </button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
