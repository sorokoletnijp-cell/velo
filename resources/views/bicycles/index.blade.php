@extends('layouts.app')

@section('title', 'Каталог — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Каталог проката</h2>
            <p>Свободные велосипеды можно выдать клиенту. Занятые и обслуживаемые недоступны — правила проверит сервер.</p>
        </div>
        <form method="GET" action="{{ route('bicycles.index') }}" class="toolbar">
            <label class="search">
                <span class="search__icon">🔎</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Марка, модель или серийный номер" autocomplete="off" />
            </label>
            <select name="type" class="control" aria-label="Тип велосипеда">
                <option value="">Все типы</option>
                @foreach ($types as $code => $label)
                    <option value="{{ $code }}" @selected($filters['type'] === $code)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="sort" class="control" aria-label="Сортировка">
                <option value="model" @selected($filters['sort'] === 'model')>По названию</option>
                <option value="rate" @selected($filters['sort'] === 'rate')>По ставке</option>
                <option value="year" @selected($filters['sort'] === 'year')>По году</option>
            </select>
            <button type="submit" class="btn btn--ghost">Найти</button>
            @if ($filters['q'] !== '' || $filters['type'] !== '')
                <a class="btn btn--ghost" href="{{ route('bicycles.index') }}">Сбросить</a>
            @endif
            @can('manage-bikes')
                <a class="btn btn--primary" href="{{ route('bicycles.create') }}">+ Добавить велосипед</a>
            @endcan
        </form>
    </section>

    @if ($bikes->isEmpty())
        <div class="state">
            <div class="state__icon">🚲</div>
            <h3>В каталоге ничего не найдено</h3>
            <p>{{ ($filters['q'] !== '' || $filters['type'] !== '') ? 'Измените запрос или сбросьте фильтр типа.' : 'В каталоге пока нет велосипедов.' }}</p>
            @can('manage-bikes')
                <a class="btn btn--primary" href="{{ route('bicycles.create') }}">Добавить велосипед</a>
            @endcan
        </div>
    @else
        <div class="grid">
            @foreach ($bikes as $bike)
                <article class="card {{ $bike->isAvailable() ? '' : 'card--muted' }}">
                    <div class="card__top">
                        <div class="badges">
                            <span class="badge badge--{{ $bike->typeCode() }}">{{ $bike->typeLabel() }}</span>
                            <span class="badge badge--{{ $bike->availabilityClass() }}">{{ $bike->availabilityLabel() }}</span>
                        </div>
                        <span class="badge">{{ $bike->serial }}</span>
                    </div>
                    <h3><a href="{{ route('bicycles.show', $bike) }}">{{ $bike->title() }}</a></h3>
                    <p class="card__meta">{{ $bike->year }} · {{ $bike->station }}</p>
                    <ul class="specs">
                        @foreach ($bike->specs() as $spec)
                            <li>{{ $spec['label'] }}: {{ $spec['value'] }}</li>
                        @endforeach
                    </ul>
                    <div class="card__footer">
                        <span class="price">{{ $bike->rate()->format() }}<small>/час</small></span>
                        @can('manage-rentals')
                            @if ($bike->isAvailable())
                                <a class="btn btn--primary btn--sm" href="{{ route('rentals.create', ['bicycle_id' => $bike->id]) }}">Выдать</a>
                            @else
                                <button class="btn btn--primary btn--sm" type="button" disabled title="{{ $bike->unavailableReason() }}">{{ $bike->availabilityLabel() }}</button>
                            @endif
                        @endcan
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
