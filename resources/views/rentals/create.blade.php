@extends('layouts.app')

@section('title', 'Новая аренда — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>{{ $isAdmin ? 'Оформление аренды' : 'Аренда велосипеда' }}</h2>
            <p>
                @if ($isAdmin)
                    Сервер проверит доступность велосипеда, блокировку клиента, лимит тарифа и заряд электровелосипеда.
                @else
                    Вы арендуете велосипед для себя. Сервер проверит доступность, лимит вашего тарифа и заряд электровелосипеда.
                @endif
            </p>
        </div>
        <a class="btn btn--ghost" href="{{ route('rentals.index') }}">← К арендам</a>
    </section>

    @if ($bikes->isEmpty() || $clients->isEmpty())
        <div class="state">
            <div class="state__icon">🚲</div>
            <h3>Нет данных для аренды</h3>
            <p>{{ $bikes->isEmpty() ? 'Нет свободных велосипедов.' : 'В базе пока нет клиентов.' }}</p>
            <a class="btn btn--primary" href="{{ $bikes->isEmpty() ? route('bicycles.index') : route('clients.create') }}">
                {{ $bikes->isEmpty() ? 'Открыть каталог' : 'Добавить клиента' }}
            </a>
        </div>
    @else
        <form method="POST" action="{{ route('rentals.store') }}" class="form-card" id="rental-form">
            @csrf
            <div class="form-row">
                <label class="field">
                    <span>Клиент</span>
                    <select name="client_id" id="rental-client" @disabled(! $isAdmin)>
                        @if ($isAdmin)
                            <option value="">— выберите клиента —</option>
                        @endif
                        @foreach ($clients as $client)
                            @php($isBlocked = $client->blocked)
                            @php($limit = $limits[$client->id] ?? 0)
                            @php($atLimit = $client->active_rentals_count >= $limit)
                            <option value="{{ $client->id }}"
                                    data-discount="{{ $discounts[$client->id] ?? 0 }}"
                                    data-limit="{{ $limit }}"
                                    @selected((string) old('client_id', $selectedClient) === (string) $client->id)
                                    @disabled($isBlocked || $atLimit)>
                                {{ $client->full_name }} · {{ $client->tierLabel() }} · аренд {{ $client->active_rentals_count }}/{{ $limit }}{{ $isBlocked ? ' · заблокирован' : ($atLimit ? ' · лимит исчерпан' : '') }}
                            </option>
                        @endforeach
                    </select>
                    @if (! $isAdmin)
                        <p class="hint">Клиент определяется по вашему профилю автоматически.</p>
                    @endif
                    @error('client_id')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </label>

                <label class="field">
                    <span>Велосипед</span>
                    <select name="bicycle_id" id="rental-bike">
                        <option value="">— выберите велосипед —</option>
                        @foreach ($bikes as $bike)
                            <option value="{{ $bike->id }}"
                                    data-rate="{{ $bike->hourly_rate }}"
                                    @selected((string) old('bicycle_id', $selectedBike) === (string) $bike->id)>
                                {{ $bike->title() }} · {{ $bike->typeLabel() }} · {{ $bike->rate()->format() }}/час
                            </option>
                        @endforeach
                    </select>
                    @error('bicycle_id')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </label>
            </div>

            <div class="form-row">
                <label class="field">
                    <span>Срок аренды, часов</span>
                    <input type="number" name="hours" id="rental-hours" value="{{ old('hours', 2) }}" min="1" max="168" />
                    @error('hours')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </label>
                <div class="field">
                    <span>Предварительная стоимость</span>
                    <div class="summary" id="rental-preview">Выберите клиента и велосипед</div>
                </div>
            </div>

            <p class="hint">Стоимость считается по фактическому времени: каждый начатый час оплачивается, просрочка — пеня 1,5 ставки за каждый начатый час просрочки.</p>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">{{ $isAdmin ? 'Оформить аренду' : 'Арендовать велосипед' }}</button>
                <a class="btn btn--ghost" href="{{ route('rentals.index') }}">Отмена</a>
            </div>
        </form>
    @endif
@endsection
