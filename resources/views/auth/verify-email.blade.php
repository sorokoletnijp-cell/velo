<x-guest-layout>
    <div class="auth-card">
        <h1>Подтверждение email</h1>
        <p class="hint">Мы отправили на ваш email ссылку для подтверждения адреса. Если письмо не пришло, отправьте его ещё раз.</p>

        @if (session('status') == 'verification-link-sent')
            <div class="alert alert--success" role="status">Новая ссылка для подтверждения отправлена на ваш email.</div>
        @endif

        <div class="btn-row">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn--primary">Отправить письмо повторно</button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn--ghost">Выйти</button>
            </form>
        </div>
    </div>
</x-guest-layout>
