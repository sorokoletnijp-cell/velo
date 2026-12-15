<x-guest-layout>
    <div class="auth-card">
        <h1>Подтверждение пароля</h1>
        <p class="hint">Это защищённый раздел. Введите пароль, чтобы продолжить.</p>

        <form method="POST" action="{{ route('password.confirm') }}" class="form">
            @csrf

            <label class="field">
                <span>Пароль</span>
                <input type="password" name="password" required autocomplete="current-password" />
                @error('password')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <button type="submit" class="btn btn--primary btn--block">Подтвердить</button>
        </form>
    </div>
</x-guest-layout>
