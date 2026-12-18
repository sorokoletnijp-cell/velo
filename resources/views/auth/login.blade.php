<x-guest-layout>
    <div class="auth-card">
        <h1>Вход в систему</h1>
        <p class="hint">Администратор управляет каталогом, клиентами и арендами. Обычный пользователь может самостоятельно арендовать и отменять аренду, видеть только свои аренды. Оператор управляет ролями.</p>

        @if (session('status'))
            <div class="alert alert--success" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="form">
            @csrf

            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
                @error('email')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Пароль</span>
                <input type="password" name="password" required autocomplete="current-password" />
                @error('password')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field field--check">
                <input type="checkbox" name="remember" value="1" />
                <span>Запомнить меня</span>
            </label>

            <button type="submit" class="btn btn--primary btn--block">Войти</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('password.request') }}">Забыли пароль?</a>
            <a href="{{ route('register') }}">Регистрация</a>
        </div>

        <div class="demo-accounts">
            <p><strong>Демо-доступ</strong></p>
            <p>Администратор: <code>admin@velorent.test</code> / <code>password</code></p>
            <p>Оператор: <code>operator@velorent.test</code> / <code>password</code></p>
            <p>Пользователь: <code>user@velorent.test</code> / <code>password</code></p>
        </div>
    </div>
</x-guest-layout>
