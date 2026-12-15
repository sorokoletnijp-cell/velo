<x-guest-layout>
    <div class="auth-card">
        <h1>Восстановление пароля</h1>
        <p class="hint">Укажите email — мы отправим ссылку для сброса пароля.</p>

        @if (session('status'))
            <div class="alert alert--success" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="form">
            @csrf

            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus />
                @error('email')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <button type="submit" class="btn btn--primary btn--block">Отправить ссылку</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('login') }}">Вернуться ко входу</a>
        </div>
    </div>
</x-guest-layout>
