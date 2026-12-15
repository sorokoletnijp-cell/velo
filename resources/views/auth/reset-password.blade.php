<x-guest-layout>
    <div class="auth-card">
        <h1>Новый пароль</h1>
        <p class="hint">Придумайте новый пароль для аккаунта.</p>

        <form method="POST" action="{{ route('password.store') }}" class="form">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" />
                @error('email')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Новый пароль</span>
                <input type="password" name="password" required autocomplete="new-password" />
                @error('password')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </label>

            <label class="field">
                <span>Подтверждение пароля</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" />
            </label>

            <button type="submit" class="btn btn--primary btn--block">Сбросить пароль</button>
        </form>
    </div>
</x-guest-layout>
