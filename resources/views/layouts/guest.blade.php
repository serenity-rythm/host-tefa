<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('tefa.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <link rel="stylesheet" href="{{ asset('css/tefa.css') }}">
</head>
<body>
    <div class="tj-guest">
        <a href="{{ route('home') }}" class="tj-guest-brand">
            <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('tefa.name') }}">
            <strong>{{ config('tefa.name') }}</strong>
            <span>Jaringan Optimalisasi Sistem dan Solusi</span>
        </a>
        <div class="tj-auth">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
