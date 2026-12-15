<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'ВелоПрокат'))</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('layouts.navigation')

<main class="page">
    @include('partials.flash')

    @isset($header)
        <header class="section-head">
            <div>{{ $header }}</div>
        </header>
    @endisset

    @hasSection('content')
        @yield('content')
    @else
        {{ $slot ?? '' }}
    @endif
</main>

<footer class="footer">
    <span>ВелоПрокат — вариант 19 «Прокат велосипедов»</span>
    <span>Laravel {{ Illuminate\Foundation\Application::VERSION }} · PHP {{ PHP_VERSION }}</span>
</footer>

<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
