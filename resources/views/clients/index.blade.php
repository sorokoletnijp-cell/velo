@extends('layouts.app')

@section('title', 'Клиенты — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Клиенты</h2>
            <p>Тариф задаёт лимит одновременных аренд: «Стандарт» — 2, VIP — 4 и скидка 10%.</p>
        </div>
        <form method="GET" action="{{ route('clients.index') }}" class="toolbar">
            <label class="search">
                <span class="search__icon">🔎</span>
                <input type="search" name="q" value="{{ $query }}" placeholder="Имя или телефон" autocomplete="off" />
            </label>
            <button type="submit" class="btn btn--ghost">Найти</button>
            @can('manage-clients')
                <a class="btn btn--primary" href="{{ route('clients.create') }}">+ Добавить клиента</a>
            @endcan
        </form>
    </section>

    @if ($clients->isEmpty())
        <div class="state">
            <div class="state__icon">🧑</div>
            <h3>{{ $query !== '' ? 'Никого не нашли' : 'Клиентов пока нет' }}</h3>
            <p>{{ $query !== '' ? 'Попробуйте другую часть имени или телефона.' : 'Зарегистрируйте клиента, чтобы выдавать ему велосипеды.' }}</p>
            @can('manage-clients')
                <a class="btn btn--primary" href="{{ route('clients.create') }}">Добавить клиента</a>
            @endcan
        </div>
    @else
        <div class="grid">
            @foreach ($clients as $client)
                @php($limit = $limits[$client->id] ?? 0)
                @php($ratio = $limit > 0 ? min(1, $client->active_rentals_count / $limit) : 0)
                <article class="card client-card">
                    <div class="client-card__head">
                        <div>
                            <h3>{{ $client->full_name }}</h3>
                            <p class="client-card__phone">{{ $client->phone }}</p>
                        </div>
                        <div class="badges">
                            <span class="badge badge--{{ $client->tier->value }}">{{ $client->tierLabel() }}</span>
                            @if ($client->blocked)
                                <span class="badge badge--blocked">Заблокирован</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="rental__sub">Активных аренд: {{ $client->active_rentals_count }} из {{ $limit }}</div>
                        <div class="meter">
                            <div class="meter__fill {{ $ratio >= 1 ? 'meter__fill--full' : '' }}" style="width: {{ (int) round($ratio * 100) }}%"></div>
                        </div>
                    </div>
                    <div class="client-card__foot">
                        <div class="btn-row">
                            @can('manage-rentals')
                                <a class="btn btn--ghost btn--sm" href="{{ route('rentals.create', ['client_id' => $client->id]) }}">Выдать</a>
                            @endcan
                            @can('manage-clients')
                                <a class="btn btn--ghost btn--sm" href="{{ route('clients.edit', $client) }}">Редактировать</a>
                                <form method="POST" action="{{ route('clients.toggle-block', $client) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--sm {{ $client->blocked ? 'btn--primary' : 'btn--danger' }}">
                                        {{ $client->blocked ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('clients.destroy', $client) }}" data-confirm="Удалить клиента из базы?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--sm btn--danger">Удалить</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
