<section>
    <h3>Удаление аккаунта</h3>
    <p class="hint">После удаления аккаунта все его данные будут стёрты без возможности восстановления.</p>

    <form method="post" action="{{ route('profile.destroy') }}" class="form" data-confirm="Удалить аккаунт? Это действие нельзя отменить.">
        @csrf
        @method('delete')

        <label class="field">
            <span>Пароль для подтверждения</span>
            <input id="delete_password" name="password" type="password" autocomplete="current-password" />
            @foreach ($errors->userDeletion->get('password') as $message)
                <p class="field__error">{{ $message }}</p>
            @endforeach
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--danger">Удалить аккаунт</button>
        </div>
    </form>
</section>
