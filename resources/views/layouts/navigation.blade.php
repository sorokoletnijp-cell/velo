<header class="topbar">
    <a class="brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">
        <span class="brand__logo">🚲</span>
        <span class="brand__text">
            <strong>ВелоПрокат</strong>
            <small>прокат велосипедов</small>
        </span>
    </a>

    @auth
        <nav class="tabs" aria-label="Разделы">
            <a class="tab {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">Обзор</a>
            <a class="tab {{ request()->routeIs('bicycles.*') ? 'is-active' : '' }}" href="{{ route('bicycles.index') }}">Каталог</a>
            @can('manage-clients')
                <a class="tab {{ request()->routeIs('clients.*') ? 'is-active' : '' }}" href="{{ route('clients.index') }}">Клиенты</a>
            @endcan
            @unless (auth()->user()->isOperator())
                <a class="tab {{ request()->routeIs('rentals.index', 'rentals.show') ? 'is-active' : '' }}" href="{{ route('rentals.index') }}">
                    @can('manage-rentals') Аренды @else Мои аренды @endcan
                </a>
            @endunless
            @can('view-rental-deadlines')
                <a class="tab {{ request()->routeIs('rentals.remaining') ? 'is-active' : '' }}" href="{{ route('rentals.remaining') }}">Сроки аренд</a>
            @endcan
            @can('manage-users')
                <a class="tab {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">Пользователи</a>
            @endcan
        </nav>
        <div class="user">
            <span class="user__text">{{ auth()->user()->name }}<small>{{ auth()->user()->roleLabel() }}</small></span>
            <a class="btn btn--ghost btn--sm" href="{{ route('profile.edit') }}">Профиль</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn--ghost btn--sm">Выйти</button>
            </form>
        </div>
    @else
        <div class="guest-links">
            <a class="btn btn--ghost" href="{{ route('login') }}">Войти</a>
            <a class="btn btn--primary" href="{{ route('register') }}">Регистрация</a>
        </div>
    @endauth
</header>
