<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'UNCP Room') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-white border-b border-[#E0E9E2] py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div>
                <h1 class="text-xl font-bold text-[#102B22]">{{ config('app.name') }}</h1>
                <p class="text-sm text-[#8FA898] mt-0.5">SIRU UC Palopo</p>
            </div>
            <nav class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="text-sm text-[#64756B] hover:text-[#102B22] font-medium">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-[#64756B] hover:text-[#102B22] font-medium">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>
    <main class="flex-1 flex items-center justify-center py-12 px-4">
        <div class="text-center max-w-md">
            <h2 class="text-2xl font-bold text-[#102B22] mb-2">Selamat Datang di {{ config('app.name') }}</h2>
            <p class="text-[#8FA898] mb-6">Sistem Informasi Reservasi Ruang Kuliah Universitas Cromoholo Palopo</p>
            @if (!auth()->check())
                <a href="{{ route('login') }}" class="inline-block bg-[#087A43] text-white px-6 py-2 rounded-md text-sm font-medium hover:bg-[#066536]">Mulai Masuk</a>
            @endif
        </div>
    </main>
    <footer class="border-t border-[#E0E9E2] py-4 text-center text-xs text-[#8FA898]">
        &copy; {{ date('Y') }} {{ config('app.name') }} — SIRU UC Palopo
    </footer>
</body>
</html>