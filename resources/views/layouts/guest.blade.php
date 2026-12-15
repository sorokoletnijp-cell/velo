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
<main class="page page--guest">
    <a class="brand brand--center" href="{{ url('/') }}">
        <span class="brand__logo">🚲</span>
        <span class="brand__text">
            <strong>ВелоПрокат</strong>
            <small>прокат велосипедов</small>
        </span>
    </a>

    {{ $slot }}
</main>

<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
