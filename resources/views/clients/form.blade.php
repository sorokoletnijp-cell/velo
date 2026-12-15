@extends('layouts.app')

@php($isEdit = $client !== null)

@section('title', $isEdit ? 'Редактирование клиента — ВелоПрокат' : 'Новый клиент — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>{{ $isEdit ? 'Редактирование клиента' : 'Новый клиент' }}</h2>
            <p>{{ $isEdit ? $client->full_name : 'После регистрации клиенту можно выдавать велосипеды.' }}</p>
        </div>
        <a class="btn btn--ghost" href="{{ route('clients.index') }}">← К клиентам</a>
    </section>

    <form method="POST" action="{{ $isEdit ? route('clients.update', $client) : route('clients.store') }}" class="form-card">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="form-row">
            <label class="field">
                <span>ФИО</span>
                <input type="text" name="full_name" value="{{ old('full_name', $client?->full_name) }}" placeholder="Анна Смирнова" />
                @error('full_name')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
            <label class="field">
                <span>Телефон</span>
                <input type="text" name="phone" value="{{ old('phone', $client?->phone) }}" placeholder="+7 999 123-45-67" />
                @error('phone')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>
        </div>

        <label class="field">
            <span>Тариф</span>
            <select name="tier">
                <option value="standard" @selected(old('tier', $client?->tier?->value ?? 'standard') === 'standard')>Стандарт — 2 аренды, без скидки</option>
                <option value="vip" @selected(old('tier', $client?->tier?->value ?? 'standard') === 'vip')>VIP — 4 аренды и скидка 10%</option>
            </select>
            @error('tier')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </label>

        <p class="hint">Телефон должен содержать не меньше 10 цифр и быть уникальным.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ $isEdit ? 'Сохранить изменения' : 'Зарегистрировать клиента' }}</button>
            <a class="btn btn--ghost" href="{{ route('clients.index') }}">Отмена</a>
        </div>
    </form>
@endsection
