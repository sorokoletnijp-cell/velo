@extends('layouts.app')

@section('title', 'Пользователи — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Пользователи</h2>
            <p>Раздел доступен только администратору.</p>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <h3>Учётные записи</h3>
            <span class="hint">Всего: {{ $users->count() }}</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Подтверждение email</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($users as $account)
                    <tr>
                        <td>{{ $account->name }} @if ($account->is(auth()->user()))<span class="hint">(вы)</span>@endif</td>
                        <td>{{ $account->email }}</td>
                        <td>
                            <span class="badge {{ $account->isAdmin() ? 'badge--vip' : 'badge--available' }}">{{ $account->roleLabel() }}</span>
                        </td>
                        <td>
                            @if ($account->hasVerifiedEmail())
                                <span class="badge badge--available">Подтверждён</span>
                            @else
                                <span class="badge badge--blocked">Не подтверждён</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
