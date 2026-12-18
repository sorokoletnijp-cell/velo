@extends('layouts.app')

@section('title', 'Обзор — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Обзор проката</h2>
            <p>
                @if ($isAdmin)
                    Ключевые показатели и последние операции.
                @elseif (auth()->user()->isOperator())
                    <strong>Оператор:</strong> сроки аренд всех пользователей — в разделе «Сроки аренд».
                @else
                    <strong>Мои аренды:</strong> здесь показана только ваша история аренд. Вы можете арендовать велосипед из каталога и отменить свою активную аренду.
                @endif
            </p>
        </div>
        <div class="toolbar">
            @can('manage-rentals')
                <a class="btn btn--primary" href="{{ route('rentals.create') }}">Оформить аренду</a>
            @else
                @if (auth()->user()->isUser() && auth()->user()->client)
                    <a class="btn btn--primary" href="{{ route('rentals.create') }}">Арендовать велосипед</a>
                @endif
            @endcan
            @can('manage-bikes')
                <a class="btn btn--ghost" href="{{ route('bicycles.create') }}">Добавить велосипед</a>
            @endcan
            @can('view-rental-deadlines')
                <a class="btn btn--ghost" href="{{ route('rentals.remaining') }}">Сроки аренд</a>
            @endcan
        </div>
    </section>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Всего велосипедов</span>
            <strong>{{ $stats['total'] }}</strong>
            <small>свободно {{ $stats['available'] }}</small>
        </div>
        <div class="stat-card">
            <span>В аренде</span>
            <strong>{{ $stats['active'] }}</strong>
            <small>просрочено {{ $stats['overdue'] }}</small>
        </div>
        <div class="stat-card">
            <span>На обслуживании</span>
            <strong>{{ $stats['maintenance'] }}</strong>
            <small>требуют внимания</small>
        </div>
        @if ($isAdmin)
            <div class="stat-card">
                <span>Клиенты</span>
                <strong>{{ $stats['clients'] }}</strong>
                <small>в базе проката</small>
            </div>
        @endif
        <div class="stat-card stat-card--accent">
            <span>{{ $isAdmin ? 'Выручка' : 'Сумма моих аренд' }}</span>
            <strong>{{ number_format($stats['revenue'], 0, ',', ' ') }} ₽</strong>
            <small>по закрытым арендам</small>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h3>{{ $isAdmin ? 'Последние аренды' : 'Мои аренды' }}</h3>
            <a href="{{ route('rentals.index') }}">{{ $isAdmin ? 'Все аренды' : 'Мои аренды' }} →</a>
        </div>
        @if ($recent->isEmpty())
            <p class="empty">Аренд пока нет.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Велосипед</th>
                        <th>Клиент</th>
                        <th>Начало</th>
                        <th>Статус</th>
                        <th class="text-right">Стоимость</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($recent as $rental)
                        @php($status = $rental->status())
                        <tr>
                            <td><a href="{{ route('rentals.show', $rental) }}">{{ $rental->rentable?->title() ?? '—' }}</a></td>
                            <td>{{ $rental->client?->full_name ?? '—' }}</td>
                            <td>{{ $rental->started_at->format('d.m.Y H:i') }}</td>
                            <td><span class="badge badge--{{ $status->value }}">{{ $status->label() }}</span></td>
                            <td class="text-right">
                                @if ($rental->total_cost !== null)
                                    {{ number_format((float) $rental->total_cost, 0, ',', ' ') }} ₽
                                @else
                                    <span class="hint">расчёт при возврате</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
