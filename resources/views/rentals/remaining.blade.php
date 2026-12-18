@extends('layouts.app')

@section('title', 'Сроки аренд — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Сроки аренд</h2>
            <p>Оставшееся время по всем активным арендам пользователей. Каждый час пользователям отправляется письмо с напоминанием.</p>
        </div>
        @can('manage-rentals')
            <div class="toolbar">
                <a class="btn btn--ghost" href="{{ route('rentals.index') }}">Все аренды</a>
            </div>
        @endcan
    </section>

    <section class="panel">
        <div class="panel__head">
            <h3>Активные аренды</h3>
            <span class="hint">Всего: {{ $rentals->count() }}</span>
        </div>

        @if ($rentals->isEmpty())
            <p class="empty">Активных аренд нет.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>№</th>
                        <th>Велосипед</th>
                        <th>Клиент</th>
                        <th>Email пользователя</th>
                        <th>До возврата</th>
                        <th>Осталось</th>
                        <th>Статус</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($rentals as $rental)
                        @php($rentalStatus = $rental->status())
                        <tr class="{{ $rentalStatus === App\Enums\RentalStatus::Overdue ? 'row--overdue' : '' }}">
                            <td>
                                @can('manage-rentals')
                                    <a href="{{ route('rentals.show', $rental) }}">#{{ $rental->id }}</a>
                                @else
                                    #{{ $rental->id }}
                                @endcan
                            </td>
                            <td>{{ $rental->rentable?->title() ?? '—' }}</td>
                            <td>{{ $rental->client?->full_name ?? '—' }}</td>
                            <td>{{ $rental->client?->user?->email ?? '—' }}</td>
                            <td>{{ $rental->due_at->format('d.m.Y H:i') }}</td>
                            <td>
                                <span class="{{ $rental->isOverdue() ? 'text-danger' : '' }}">{{ $rental->remainingLabel() }}</span>
                            </td>
                            <td><span class="badge badge--{{ $rentalStatus->value }}">{{ $rentalStatus->label() }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
