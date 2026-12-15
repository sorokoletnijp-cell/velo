@extends('layouts.app')

@section('title', 'Пользователи — ВелоПрокат')

@section('content')
    <section class="section-head">
        <div>
            <h2>Пользователи</h2>
            <p>Раздел доступен администратору и оператору. Оператор — главная роль: он может менять роли всех, включая администраторов. Роль «Оператор» через форму не назначается; администратор не может менять роль оператора.</p>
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
                    @php($canEditRole = auth()->user()->can('update-role', $account))
                    @php($allowedRoles = \App\Models\User::ASSIGNABLE_ROLES)
                    <tr>
                        <td>{{ $account->name }} @if ($account->is(auth()->user()))<span class="hint">(вы)</span>@endif</td>
                        <td>{{ $account->email }}</td>
                        <td>
                            @if ($canEditRole)
                                <form method="POST" action="{{ route('admin.users.role.update', $account) }}" class="role-form">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="control" aria-label="Роль пользователя {{ $account->email }}">
                                        @foreach ($allowedRoles as $role)
                                            <option value="{{ $role }}" @selected($account->role === $role)>
                                                {{ \App\Models\User::roleLabelFor($role) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn--primary btn--sm">Изменить</button>
                                </form>
                            @else
                                <span class="badge {{ ['admin' => 'badge--vip', 'operator' => 'badge--operator', 'user' => 'badge--available'][$account->role] ?? 'badge--available' }}">
                                    {{ $account->roleLabel() }}
                                </span>
                                @if ($account->is(auth()->user()))
                                    <span class="hint">свою роль изменить нельзя</span>
                                @elseif ($account->isOperator())
                                    <span class="hint">роль оператора может менять только другой оператор</span>
                                @endif
                            @endif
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
