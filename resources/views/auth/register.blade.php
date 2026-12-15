<x-guest-layout>
    <div class="auth-card">
        <h1>Регистрация</h1>
        <p class="hint">Новый аккаунт получает обычный пользовательский доступ и клиентский профиль. Пользователь увидит только историю своих аренд.</p>

        <form method="POST" action="{{ route('register') }}" class="form">
            @csrf

            <label class="field">
                <span>Имя</span>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" />
                @error('name')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
                @error('email')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Телефон</span>
                <input type="text" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+7 999 123-45-67" />
                @error('phone')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Пароль</span>
                <input type="password" name="password" required autocomplete="new-password" />
                @error('password')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Подтверждение пароля</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" />
            </label>

            <button type="submit" class="btn btn--primary btn--block">Зарегистрироваться</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('login') }}">Уже есть аккаунт? Войти</a>
        </div>
    </div>
</x-guest-layout>
