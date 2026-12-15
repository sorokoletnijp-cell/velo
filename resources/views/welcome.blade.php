<x-app-layout>
    <section class="section-head">
        <div>
            <h2>ВелоПрокат</h2>
            <p>Учебный проект по ООП на Laravel: велосипеды, клиенты и аренды.</p>
        </div>
        <div class="toolbar">
            <a class="btn btn--primary" href="{{ route('login') }}">Войти</a>
            <a class="btn btn--ghost" href="{{ route('register') }}">Регистрация</a>
        </div>
    </section>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Каталог</span>
            <strong>3 типа</strong>
            <small>городские, горные и электро</small>
        </div>
        <div class="stat-card">
            <span>Клиенты</span>
            <strong>2 тарифа</strong>
            <small>Стандарт и VIP</small>
        </div>
        <div class="stat-card">
            <span>Аренда</span>
            <strong>по часам</strong>
            <small>выдача, возврат и пеня</small>
        </div>
        <div class="stat-card stat-card--accent">
            <span>Роли</span>
            <strong>2 доступа</strong>
            <small>администратор и пользователь</small>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h3>Возможности</h3>
            <a href="{{ route('login') }}">Войти в систему →</a>
        </div>
        <p>Администратор управляет каталогом, клиентами, арендами и пользователями. Обычный пользователь может только просматривать разделы и редактировать свой профиль. Демо-данные создаются командой <code>php artisan migrate:fresh --seed</code>.</p>
    </section>
</x-app-layout>
