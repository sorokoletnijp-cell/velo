<section>
    <h3>Смена пароля</h3>
    <p class="hint">Используйте длинный пароль, чтобы защитить аккаунт.</p>

    <form method="post" action="{{ route('password.update') }}" class="form">
        @csrf
        @method('put')

        <label class="field">
            <span>Текущий пароль</span>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            @foreach ($errors->updatePassword->get('current_password') as $message)
                <p class="field__error">{{ $message }}</p>
            @endforeach
        </label>

        <label class="field">
            <span>Новый пароль</span>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password" />
            @foreach ($errors->updatePassword->get('password') as $message)
                <p class="field__error">{{ $message }}</p>
            @endforeach
        </label>

        <label class="field">
            <span>Подтверждение пароля</span>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Сохранить</button>
            @if (session('status') === 'password-updated')
                <span class="hint">Сохранено.</span>
            @endif
        </div>
    </form>
</section>
