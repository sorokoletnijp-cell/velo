<section>
    <h3>Данные профиля</h3>
    <p class="hint">Имя и email, которые используются для входа в систему.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="form">
        @csrf
        @method('patch')

        <label class="field">
            <span>Имя</span>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" />
            @error('name')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </label>

        <label class="field">
            <span>Email</span>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" />
            @error('email')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </label>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="alert alert--error" role="alert">
                Ваш email не подтверждён.
                <button form="send-verification" type="submit" class="btn btn--ghost btn--sm">Отправить письмо повторно</button>
            </div>

            @if (session('status') === 'verification-link-sent')
                <p class="hint">Новая ссылка для подтверждения отправлена на ваш email.</p>
            @endif
        @endif

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Сохранить</button>
            @if (session('status') === 'profile-updated')
                <span class="hint">Сохранено.</span>
            @endif
        </div>
    </form>
</section>
