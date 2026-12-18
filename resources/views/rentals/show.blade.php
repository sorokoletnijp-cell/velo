@extends('layouts.app')

@section('title', 'Аренда #'.$rental->id.' — ВелоПрокат')

@section('content')
    @php($rentalStatus = $rental->status())
    <section class="section-head">
        <div>
            <h2>Аренда #{{ $rental->id }}</h2>
            <p>{{ $rental->rentable?->title() ?? 'Велосипед удалён' }} · {{ $rental->client?->full_name ?? 'Клиент удалён' }}</p>
        </div>
        <div class="toolbar">
            <a class="btn btn--ghost" href="{{ route('rentals.index') }}">← К арендам</a>
            @if ($rental->isActive())
                @can('cancel-rental', $rental)
                    <form method="POST" action="{{ route('rentals.return', $rental) }}" data-confirm="Закрыть аренду и рассчитать стоимость?">
                        @csrf
                        <button type="submit" class="btn btn--primary">
                            {{ auth()->user()->isAdmin() ? 'Закрыть аренду' : 'Отменить аренду' }}
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </section>

    <div class="detail-grid">
        <div class="panel">
            <div class="panel__head">
                <h3>Условия</h3>
                <span class="badge badge--{{ $rentalStatus->value }}">{{ $rentalStatus->label() }}</span>
            </div>
            <ul class="specs specs--column">
                <li><span>Велосипед</span><strong>@if ($rental->rentable)<a href="{{ route('bicycles.show', $rental->rentable) }}">{{ $rental->rentable->title() }}</a>@else — @endif</strong></li>
                <li><span>Клиент</span><strong>@if ($rental->client)@can('manage-clients')<a href="{{ route('clients.edit', $rental->client) }}">{{ $rental->client->full_name }}</a>@else{{ $rental->client->full_name }}@endcan @else — @endif</strong></li>
                <li><span>Выдан</span><strong>{{ $rental->started_at->format('d.m.Y H:i') }}</strong></li>
                <li><span>Срок возврата</span><strong>{{ $rental->due_at->format('d.m.Y H:i') }}</strong></li>
                <li><span>Возвращён</span><strong>{{ $rental->returned_at?->format('d.m.Y H:i') ?? '—' }}</strong></li>
                <li><span>Ставка на момент выдачи</span><strong>{{ $rental->rate()->format() }}/час</strong></li>
                <li><span>Скидка тарифа</span><strong>{{ (int) round((float) $rental->discount * 100) }}%</strong></li>
            </ul>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h3>Расчёт стоимости</h3>
                <span class="hint">{{ $rental->isActive() ? 'предварительно' : 'итог' }}</span>
            </div>
            <ul class="price-breakdown">
                <li><span>Аренда ({{ $rental->billableHours() }} {{ App\Support\RussianPlural::hours($rental->billableHours()) }})</span><strong>{{ $price->base->format() }}</strong></li>
                <li><span>Скидка</span><strong>−{{ $price->discount->format() }}</strong></li>
                <li><span>Просрочка ({{ $rental->lateHours() }} {{ App\Support\RussianPlural::hours($rental->lateHours()) }})</span><strong>{{ $price->lateFee->format() }}</strong></li>
                <li class="price-breakdown__total"><span>{{ $rental->isActive() ? 'К оплате при возврате' : 'Итого' }}</span><strong>{{ $price->total->format() }}</strong></li>
            </ul>
            <p class="hint">Текущий расчёт использует часы и пеню на момент открытия страницы. Итог фиксируется при возврате.</p>
        </div>
    </div>
@endsection
