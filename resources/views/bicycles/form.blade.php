@extends('layouts.app')

@php($isEdit = $bicycle !== null)

@section('title', $isEdit ? 'Редактирование велосипеда — ВелоПрокат' : 'Новый велосипед — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>{{ $isEdit ? 'Редактирование велосипеда' : 'Новый велосипед' }}</h2>
            <p>{{ $isEdit ? $bicycle->title().' · '.$bicycle->typeLabel() : 'Инвентарный номер присвоит база данных, проверка — на сервере.' }}</p>
        </div>
        <a class="btn btn--ghost" href="{{ $isEdit ? route('bicycles.show', $bicycle) : route('bicycles.index') }}">← Назад</a>
    </section>

    <form method="POST"
          action="{{ $isEdit ? route('bicycles.update', $bicycle) : route('bicycles.store') }}"
          enctype="multipart/form-data"
          class="form-card">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="form-row">
            @if ($isEdit)
                <div class="field">
                    <span>Тип</span>
                    <div class="static-value">{{ $bicycle->typeLabel() }}</div>
                </div>
            @else
                <label class="field">
                    <span>Тип</span>
                    <select name="type" id="bike-type">
                        @foreach ($types as $code => $label)
                            <option value="{{ $code }}" @selected(old('type', 'city') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </label>
            @endif

            <label class="field">
                <span>Серийный номер</span>
                <input type="text" name="serial" value="{{ old('serial', $bicycle?->serial) }}" placeholder="VLR-1234" />
                @error('serial')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <div class="form-row">
            <label class="field">
                <span>Марка</span>
                <input type="text" name="brand" value="{{ old('brand', $bicycle?->brand) }}" placeholder="Stels" />
                @error('brand')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field">
                <span>Модель</span>
                <input type="text" name="model" value="{{ old('model', $bicycle?->model) }}" placeholder="Navigator 700" />
                @error('model')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <div class="form-row">
            <label class="field">
                <span>Год выпуска</span>
                <input type="number" name="year" value="{{ old('year', $bicycle?->year ?? 2025) }}" min="1990" max="2026" />
                @error('year')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field">
                <span>Ставка, ₽/час</span>
                <input type="number" name="hourly_rate" value="{{ old('hourly_rate', $bicycle?->hourly_rate ?? 250) }}" min="100" step="10" />
                @error('hourly_rate')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <label class="field">
            <span>Пункт проката</span>
            <input type="text" name="station" value="{{ old('station', $bicycle?->station ?? 'Пункт «Парк Победы»') }}" />
            @error('station')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </label>

        @php($currentType = old('type', $bicycle?->typeCode() ?? 'city'))

        <div class="form-row type-fields {{ $currentType === 'city' ? '' : 'is-hidden' }}" data-type-fields="city">
            <label class="field">
                <span>Число скоростей</span>
                <input type="number" name="speeds" value="{{ old('speeds', $bicycle?->speeds ?? 7) }}" min="1" max="24" />
                @error('speeds')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field field--check">
                <input type="checkbox" name="has_basket" value="1" @checked(old('has_basket', $bicycle?->has_basket ?? true)) />
                <span>Корзина</span>
            </label>
        </div>

        <div class="form-row type-fields {{ $currentType === 'mountain' ? '' : 'is-hidden' }}" data-type-fields="mountain">
            <label class="field">
                <span>Подвеска</span>
                <select name="suspension">
                    @foreach ($suspensions as $code => $label)
                        <option value="{{ $code }}" @selected(old('suspension', $bicycle?->suspension ?? 'hardtail') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('suspension')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field">
                <span>Диаметр колеса</span>
                <select name="wheel_size">
                    @foreach ($wheels as $wheel)
                        <option value="{{ $wheel }}" @selected((string) old('wheel_size', $bicycle?->wheel_size ?? '29') === $wheel)>{{ $wheel }}″</option>
                    @endforeach
                </select>
                @error('wheel_size')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <div class="form-row type-fields {{ $currentType === 'e_bike' ? '' : 'is-hidden' }}" data-type-fields="e_bike">
            <label class="field">
                <span>Заряд батареи, %</span>
                <input type="number" name="battery_level" value="{{ old('battery_level', $bicycle?->battery_level ?? 80) }}" min="0" max="100" />
                @error('battery_level')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field">
                <span>Запас хода, км</span>
                <input type="number" name="range_km" value="{{ old('range_km', $bicycle?->range_km ?? 60) }}" min="10" max="300" />
                @error('range_km')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <label class="field">
            <span>Фотография (jpg, png, webp, до 2 МБ)</span>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" />
            @error('photo')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </label>

        @if ($isEdit && $bicycle->photo_path)
            <div class="photo-current">
                <img src="{{ $bicycle->photoUrl() }}" alt="Фотография велосипеда" class="preview" />
                <span class="hint">Загрузите новое изображение, чтобы заменить текущее.</span>
            </div>
        @endif

        <p class="hint">Правила: год 1990…2026, ставка не ниже 100 ₽/час, серийный номер уникален среди всех типов велосипедов.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ $isEdit ? 'Сохранить изменения' : 'Добавить велосипед' }}</button>
            <a class="btn btn--ghost" href="{{ $isEdit ? route('bicycles.show', $bicycle) : route('bicycles.index') }}">Отмена</a>
        </div>
    </form>
@endsection
