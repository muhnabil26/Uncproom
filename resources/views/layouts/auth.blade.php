<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>UNCP Room — @yield('title', 'Masuk')</title>
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    @include('partials.favicon')
    @vite(['resources/css/app.css'])
    @include('partials.pwa-register')
</head>
<body class="bg-white font-sans antialiased text-[#102B22] m-0 p-0 overflow-hidden">
@yield('content')
    @include('partials.password-toggle')
    @stack('scripts')
</body>
</html>
