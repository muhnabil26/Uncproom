@php
    $pageTitle = 'UNCP Room — Sistem Reservasi Ruang Kampus';
    $pageDescription = 'Sistem informasi reservasi ruang kuliah Universitas Cokroaminoto Palopo yang modern, cepat, dan mudah digunakan.';
    $siteUrl = url('/');
    $logoUrl = asset('images/uncp-logo.png');
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'UNCP Room',
        'url' => $siteUrl,
        'description' => $pageDescription,
        'inLanguage' => 'id-ID',
        'publisher' => [
            '@type' => 'CollegeOrUniversity',
            'name' => 'Universitas Cokroaminoto Palopo',
            'alternateName' => 'UNCP',
            'logo' => $logoUrl,
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#002B14">
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="index, follow">
    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $siteUrl }}">
    @include('partials.favicon')
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="UNCP Room">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $siteUrl }}">
    <meta property="og:image" content="{{ $logoUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $logoUrl }}">
    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/landing.js'])
    <script type="application/ld+json">
        {!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
</head>
<body class="landing-page min-h-screen font-sans antialiased">
    @include('partials.splash-screen')

    <a href="#main-content" class="landing-skip-link">Lewati ke konten utama</a>

    {{-- NAVBAR --}}
    <header class="landing-nav fixed inset-x-0 top-0 z-50" data-landing-nav>
        <div class="mx-auto flex h-[76px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ $siteUrl }}" class="landing-brand flex min-w-0 items-center gap-3" aria-label="UNCP Room — Beranda">
                <span class="landing-logo-badge shrink-0">
                    <img src="{{ $logoUrl }}" alt="Logo Universitas Cokroaminoto Palopo" width="40" height="40" class="h-10 w-10 object-contain">
                </span>
                <span class="min-w-0">
                    <span class="landing-brand-name block truncate text-[15px] font-semibold tracking-tight sm:text-base">UNCP Room</span>
                    <span class="landing-brand-subtitle block truncate text-[9px] font-medium uppercase tracking-[0.22em] sm:text-[10px]">SIRU UC Palopo</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                <a href="#beranda" class="landing-nav-link is-active" data-nav-target="beranda" aria-current="page">Beranda</a>
                <a href="#fasilitas" class="landing-nav-link" data-nav-target="fasilitas">Fasilitas</a>
                <a href="#panduan" class="landing-nav-link" data-nav-target="panduan">Panduan</a>
                <a href="#tentang" class="landing-nav-link" data-nav-target="tentang">Tentang</a>
            </nav>

            <div class="hidden items-center lg:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="landing-nav-cta">
                        Dashboard
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="landing-nav-cta">
                        Masuk
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </a>
                @endauth
            </div>

            <button type="button"
                    class="landing-menu-toggle lg:hidden"
                    aria-label="Buka menu"
                    aria-expanded="false"
                    aria-controls="landing-mobile-menu"
                    data-menu-toggle>
                <span class="landing-menu-toggle__box" aria-hidden="true">
                    <span class="landing-menu-toggle__line"></span>
                    <span class="landing-menu-toggle__line"></span>
                    <span class="landing-menu-toggle__line"></span>
                </span>
            </button>
        </div>

        <div id="landing-mobile-menu" class="landing-mobile-menu lg:hidden" data-mobile-menu>
            <div class="landing-mobile-card mx-4 mb-4 sm:mx-6">
                <nav class="grid gap-1" aria-label="Navigasi mobile">
                    <a href="#beranda" class="landing-mobile-link is-active" data-nav-target="beranda" aria-current="page">Beranda</a>
                    <a href="#fasilitas" class="landing-mobile-link" data-nav-target="fasilitas">Fasilitas</a>
                    <a href="#panduan" class="landing-mobile-link" data-nav-target="panduan">Panduan</a>
                    <a href="#tentang" class="landing-mobile-link" data-nav-target="tentang">Tentang</a>
                </nav>
                <div class="mt-3 border-t border-white/10 pt-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="landing-mobile-cta">
                            Buka Dashboard
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="landing-mobile-cta">
                            Masuk ke UNCP Room
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main id="main-content">
        {{-- HERO --}}
        <section id="beranda" class="landing-hero relative overflow-hidden" aria-labelledby="hero-title">
            <div class="landing-hero__orb landing-hero__orb--one" aria-hidden="true"></div>
            <div class="landing-hero__orb landing-hero__orb--two" aria-hidden="true"></div>
            <div class="landing-hero__grid" aria-hidden="true"></div>

            <div class="relative z-10 mx-auto max-w-7xl px-4 pb-16 pt-[132px] sm:px-6 sm:pt-[148px] lg:px-8 lg:pb-24 lg:pt-40">
                <div class="grid items-center gap-12 lg:grid-cols-[minmax(0,1.04fr)_minmax(0,.96fr)] lg:gap-16">
                    <div class="landing-hero__copy max-w-2xl">
                        <p class="landing-eyebrow landing-eyebrow--light">
                            <span class="landing-eyebrow__dot"></span>
                            Sistem Reservasi Ruang Kampus
                        </p>

                        <h1 id="hero-title" class="mt-6 text-4xl font-semibold leading-[1.02] tracking-[-0.045em] text-white sm:text-5xl lg:text-6xl xl:text-[4.5rem]">
                            Selamat Datang di
                            <span class="mt-2 block">
                                <span class="landing-hero__accent">UNCP</span> Room
                            </span>
                        </h1>

                        <p class="mt-6 max-w-xl text-base leading-relaxed text-white/65 sm:text-lg">
                            Sistem informasi reservasi ruang kuliah Universitas Cokroaminoto Palopo yang modern, cepat, dan mudah digunakan.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                            @auth
                                <a href="{{ route('dashboard') }}" class="landing-btn landing-btn--primary">
                                    Buka Dashboard
                                    <svg class="landing-btn__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="landing-btn landing-btn--primary">
                                    Mulai Masuk
                                    <svg class="landing-btn__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </a>
                            @endauth
                            <a href="#fasilitas" class="landing-btn landing-btn--ghost">
                                Lihat Fasilitas
                                <svg class="landing-btn__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                                </svg>
                            </a>
                        </div>

                        <ul class="mt-8 flex flex-wrap gap-2.5 text-xs font-medium text-white/70">
                            <li class="landing-meta-chip">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                                Data ruangan terintegrasi
                            </li>
                            <li class="landing-meta-chip">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                                Pengajuan terkelola
                            </li>
                            <li class="landing-meta-chip">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                </svg>
                                Akses aman
                            </li>
                        </ul>
                    </div>

                    <div class="landing-hero__visual relative mx-auto w-full max-w-xl lg:max-w-none" aria-hidden="true">
                        <div class="landing-visual-frame">
                            <svg class="landing-campus-art" viewBox="0 0 720 560" preserveAspectRatio="xMidYMid slice" fill="none">
                                <defs>
                                    <linearGradient id="uncp-hero-sky" x1="80" y1="20" x2="640" y2="540" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#005C28"/>
                                        <stop offset="0.55" stop-color="#003D1C"/>
                                        <stop offset="1" stop-color="#002B14"/>
                                    </linearGradient>
                                    <radialGradient id="uncp-hero-halo" cx="0" cy="0" r="1" gradientTransform="translate(545 113) rotate(128) scale(238)" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#00923F" stop-opacity="0.42"/>
                                        <stop offset="1" stop-color="#00923F" stop-opacity="0"/>
                                    </radialGradient>
                                    <linearGradient id="uncp-hero-tower" x1="250" y1="166" x2="480" y2="486" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#007A35"/>
                                        <stop offset="1" stop-color="#004A21"/>
                                    </linearGradient>
                                    <linearGradient id="uncp-hero-wing" x1="100" y1="260" x2="220" y2="486" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#005C28"/>
                                        <stop offset="1" stop-color="#00351A"/>
                                    </linearGradient>
                                    <linearGradient id="uncp-hero-glass" x1="360" y1="230" x2="360" y2="486" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#DDF7E6" stop-opacity="0.34"/>
                                        <stop offset="0.55" stop-color="#00923F" stop-opacity="0.12"/>
                                        <stop offset="1" stop-color="#002B14" stop-opacity="0.35"/>
                                    </linearGradient>
                                    <linearGradient id="uncp-hero-ground" x1="40" y1="470" x2="680" y2="560" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#003D1C"/>
                                        <stop offset="1" stop-color="#002B14"/>
                                    </linearGradient>
                                    <pattern id="uncp-hero-windows" width="28" height="26" patternUnits="userSpaceOnUse">
                                        <rect width="19" height="14" rx="3" fill="#DDF7E6" fill-opacity="0.28"/>
                                    </pattern>
                                </defs>

                                <rect width="720" height="560" fill="url(#uncp-hero-sky)"/>
                                <rect width="720" height="560" fill="url(#uncp-hero-halo)"/>

                                <g opacity="0.14" stroke="#DDF7E6">
                                    <path d="M0 90h720M0 160h720M0 230h720M0 300h720M0 370h720M0 440h720"/>
                                    <path d="M90 40v480M180 40v480M270 40v480M360 40v480M450 40v480M540 40v480M630 40v480"/>
                                </g>

                                <g opacity="0.32">
                                    <path d="M28 364h74v122H28z" fill="#00351A"/>
                                    <path d="M612 340h80v146h-80z" fill="#00351A"/>
                                    <path d="M596 300h40v40h-40z" fill="#004A21"/>
                                    <path d="M52 330h50v34H52z" fill="#004A21"/>
                                </g>

                                <path d="M0 492c94-25 178-34 264-31 109 4 193 35 286 31 67-3 121-17 170-31v99H0v-68Z" fill="url(#uncp-hero-ground)"/>
                                <path d="M0 512c126-24 242-26 360-8 118 18 236 16 360-6v62H0v-48Z" fill="#002B14" fill-opacity="0.72"/>

                                <path d="M92 286 220 250v236H92V286Z" fill="url(#uncp-hero-wing)"/>
                                <path d="m92 286 128-36v236L92 486V286Z" fill="#005C28" fill-opacity="0.72"/>
                                <rect x="118" y="320" width="74" height="116" fill="url(#uncp-hero-windows)" opacity="0.76"/>

                                <path d="M500 268 628 238v248H500V268Z" fill="url(#uncp-hero-wing)"/>
                                <path d="m500 268 128-30v248L500 486V268Z" fill="#003D1C" fill-opacity="0.7"/>
                                <rect x="528" y="302" width="74" height="134" fill="url(#uncp-hero-windows)" opacity="0.72"/>

                                <path d="M240 214 360 162l120 52v272H240V214Z" fill="url(#uncp-hero-tower)"/>
                                <path d="M240 214 360 162l120 52-120 50-120-50Z" fill="#007A35"/>
                                <path d="m360 264 120-50v34L360 298l-120-50v-34l120 50Z" fill="#002B14" fill-opacity="0.36"/>

                                <rect x="266" y="292" width="188" height="148" fill="url(#uncp-hero-windows)" opacity="0.9"/>
                                <rect x="282" y="310" width="48" height="112" fill="#DDF7E6" fill-opacity="0.12"/>
                                <rect x="390" y="310" width="48" height="112" fill="#DDF7E6" fill-opacity="0.08"/>

                                <path d="M300 264h120v222H300V264Z" fill="url(#uncp-hero-glass)"/>
                                <path d="M360 264v222M300 338h120M300 412h120" stroke="#DDF7E6" stroke-opacity="0.16"/>

                                <path d="M327 486v-67c0-20 15-36 33-36s33 16 33 36v67h-66Z" fill="#002B14"/>
                                <rect x="352" y="426" width="16" height="60" rx="8" fill="#DDF7E6" fill-opacity="0.26"/>

                                <g opacity="0.9">
                                    <path d="M78 486v-74" stroke="#00351A" stroke-width="8" stroke-linecap="round"/>
                                    <path d="M78 420c-28-7-40-25-38-51 27 1 43 18 38 51Z" fill="#00923F" fill-opacity="0.45"/>
                                    <path d="M79 432c26-7 38-24 36-48-24 1-39 17-36 48Z" fill="#DDF7E6" fill-opacity="0.28"/>

                                    <path d="M642 486v-66" stroke="#00351A" stroke-width="7" stroke-linecap="round"/>
                                    <path d="M642 428c-24-6-35-22-33-45 23 1 38 16 33 45Z" fill="#00923F" fill-opacity="0.4"/>
                                </g>

                                <circle cx="605" cy="112" r="42" fill="#FFF500" fill-opacity="0.14"/>
                                <circle cx="605" cy="112" r="18" fill="#FFF500" fill-opacity="0.2"/>
                            </svg>

                            <div class="landing-visual__shade"></div>

                            <div class="landing-visual__brand">
                                <img src="{{ $logoUrl }}" alt="" width="30" height="30" class="h-[30px] w-[30px] object-contain" loading="lazy">
                                <div>
                                    <p class="text-[11px] font-semibold text-white">Kampus UNCP</p>
                                    <p class="text-[9px] uppercase tracking-[0.18em] text-white/70">Palopo</p>
                                </div>
                            </div>

                            <div class="landing-float-pill">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s7-4.35 7-11a7 7 0 1 0-14 0c0 6.65 7 11 7 11Z"/>
                                    <circle cx="12" cy="10" r="2.25" stroke-width="2"/>
                                </svg>
                                Kampus Palopo
                            </div>

                            <div class="landing-float-card">
                                <div class="landing-float-card__icon">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="landing-float-card__title">Reservasi Mudah,</p>
                                    <p class="landing-float-card__title">Akses Kapan Saja</p>
                                </div>
                                <span class="landing-float-card__pulse"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STATISTIK --}}
                <div class="landing-stats-panel mt-14 lg:mt-20" data-reveal>
                    <div class="flex flex-col gap-3 border-b border-white/10 pb-5 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="landing-eyebrow landing-eyebrow--light">
                                <span class="landing-eyebrow__dot"></span>
                                Data Kampus
                            </p>
                            <h2 id="landing-stats-title" class="mt-2 text-lg font-semibold text-white">Kampus dalam angka</h2>
                        </div>
                        <p class="inline-flex items-center gap-2 text-xs text-white/65">
                            <span class="landing-status-dot landing-status-dot--accent"></span>
                            Langsung dari database kampus
                        </p>
                    </div>

                    <dl class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-4 lg:gap-y-0 lg:divide-x lg:divide-white/10">
                        <div class="landing-stat lg:px-7 lg:first:pl-0">
                            <dt class="landing-stat__label">
                                <span class="landing-stat__icon">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 21V8l8-4 8 4v13M9 21v-5h6v5M8 11h.01M12 11h.01M16 11h.01"/>
                                    </svg>
                                </span>
                                Gedung
                            </dt>
                            <dd class="landing-stat__value">{{ number_format($landingStats['buildings'], 0, ',', '.') }}</dd>
                            <p class="landing-stat__caption">Gedung terdaftar</p>
                        </div>

                        <div class="landing-stat lg:px-7">
                            <dt class="landing-stat__label">
                                <span class="landing-stat__icon">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 6h16v12H4zM8 18v2m8-2v2M8 10h8M8 14h5"/>
                                    </svg>
                                </span>
                                Ruangan
                            </dt>
                            <dd class="landing-stat__value">{{ number_format($landingStats['rooms'], 0, ',', '.') }}</dd>
                            <p class="landing-stat__caption">Seluruh ruangan</p>
                        </div>

                        <div class="landing-stat lg:px-7">
                            <dt class="landing-stat__label">
                                <span class="landing-stat__icon">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3M7.5 15h9"/>
                                    </svg>
                                </span>
                                Laboratorium
                            </dt>
                            <dd class="landing-stat__value">{{ number_format($landingStats['laboratories'], 0, ',', '.') }}</dd>
                            <p class="landing-stat__caption">Ruang praktikum</p>
                        </div>

                        <div class="landing-stat lg:px-7">
                            <dt class="landing-stat__label">
                                <span class="landing-stat__icon">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                </span>
                                Pengguna
                            </dt>
                            <dd class="landing-stat__value">{{ number_format($landingStats['users'], 0, ',', '.') }}</dd>
                            <p class="landing-stat__caption">Akun terdaftar</p>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        {{-- FASILITAS --}}
        <section id="fasilitas" class="landing-section landing-facilities" aria-labelledby="facilities-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="landing-section-heading" data-reveal>
                    <div class="max-w-2xl">
                        <p class="landing-eyebrow">
                            <span class="landing-eyebrow__dot"></span>
                            Fasilitas Kampus
                        </p>
                        <h2 id="facilities-title" class="landing-section-title">Fasilitas Unggulan</h2>
                        <p class="landing-section-description">
                            Ruang perkuliahan, laboratorium, dan ruang berkapasitas besar yang siap mendukung kegiatan akademik di lingkungan Universitas Cokroaminoto Palopo.
                        </p>
                    </div>
                    <p class="landing-section-note">
                        <span class="landing-status-dot"></span>
                        Data ruangan diperbarui dari database
                    </p>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article class="landing-facility-card" data-reveal>
                        <div class="landing-facility-media landing-facility-media--classroom">
                            <span class="landing-facility-badge">{{ number_format($landingFacilities['classrooms'], 0, ',', '.') }} ruang</span>
                            <svg class="landing-facility-art" viewBox="0 0 420 240" fill="none" aria-hidden="true">
                                <path d="M36 194h348" stroke="#DDF7E6" stroke-opacity="0.26"/>
                                <path d="M84 70h252v96H84z" fill="#003D1C" fill-opacity="0.82" stroke="#DDF7E6" stroke-opacity="0.18"/>
                                <path d="M84 70 210 28l126 42-126 34L84 70Z" fill="#005C28"/>
                                <path d="M108 88h204v18H108zM108 120h62v30h-62zM186 120h62v30h-62zM264 120h48v30h-48z" fill="#DDF7E6" fill-opacity="0.18"/>
                                <path d="M180 166v28h60v-28M196 194h28" stroke="#DDF7E6" stroke-opacity="0.35" stroke-width="2"/>
                                <circle cx="340" cy="54" r="26" fill="#FFF500" fill-opacity="0.14"/>
                            </svg>
                            <span class="landing-media-label">Ilustrasi fasilitas</span>
                        </div>
                        <div class="landing-facility-body">
                            <div class="landing-facility-icon">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16v12H4zM8 18v2m8-2v2M8 10h8M8 14h5"/>
                                </svg>
                            </div>
                            <h3 class="landing-facility-title">Ruang Kelas</h3>
                            <p class="landing-facility-description">
                                Ruang perkuliahan aktif dengan fasilitas pendukung untuk kegiatan belajar mengajar.
                            </p>
                            <div class="landing-facility-info">
                                <span>{{ number_format($landingFacilities['classrooms'], 0, ',', '.') }} ruang</span>
                                <span>Kapasitas hingga {{ number_format($landingFacilities['maxCapacity'], 0, ',', '.') }} orang</span>
                            </div>
                            <a href="{{ route('facilities.index') }}" class="landing-card-link">
                                Lihat Fasilitas
                                <span class="landing-card-link__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </span>
                            </a>
                        </div>
                    </article>

                    <article class="landing-facility-card" data-reveal>
                        <div class="landing-facility-media landing-facility-media--laboratory">
                            <span class="landing-facility-badge">{{ number_format($landingFacilities['laboratories'], 0, ',', '.') }} lab</span>
                            <svg class="landing-facility-art" viewBox="0 0 420 240" fill="none" aria-hidden="true">
                                <path d="M40 188h340" stroke="#DDF7E6" stroke-opacity="0.26"/>
                                <path d="M76 56h268v118H76z" fill="#003D1C" fill-opacity="0.82" stroke="#DDF7E6" stroke-opacity="0.18"/>
                                <path d="M94 76h232v14H94z" fill="#DDF7E6" fill-opacity="0.16"/>
                                <path d="M106 108h44v38h-44zM164 108h44v38h-44zM222 108h44v38h-44zM280 108h30v38h-30z" fill="#DDF7E6" fill-opacity="0.16"/>
                                <path d="M128 174v14m54-14v14m58-14v14m46-14v14" stroke="#DDF7E6" stroke-opacity="0.4" stroke-width="2"/>
                                <path d="M176 108v38M234 108v38" stroke="#002B14" stroke-opacity="0.4"/>
                                <circle cx="330" cy="54" r="30" fill="#FFF500" fill-opacity="0.14"/>
                                <path d="M142 56v-14m136 14v-14" stroke="#DDF7E6" stroke-opacity="0.3" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <span class="landing-media-label">Ilustrasi fasilitas</span>
                        </div>
                        <div class="landing-facility-body">
                            <div class="landing-facility-icon">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3M7.5 15h9"/>
                                </svg>
                            </div>
                            <h3 class="landing-facility-title">Laboratorium</h3>
                            <p class="landing-facility-description">
                                Laboratorium dengan perangkat praktikum dan fasilitas IT untuk mendukung kegiatan pembelajaran.
                            </p>
                            <div class="landing-facility-info">
                                <span>{{ number_format($landingFacilities['laboratories'], 0, ',', '.') }} laboratorium</span>
                                <span>Ruang praktikum</span>
                            </div>
                            <a href="{{ route('facilities.index') }}" class="landing-card-link">
                                Lihat Fasilitas
                                <span class="landing-card-link__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </span>
                            </a>
                        </div>
                    </article>

                    <article class="landing-facility-card md:col-span-2 lg:col-span-1" data-reveal>
                        <div class="landing-facility-media landing-facility-media--large">
                            <span class="landing-facility-badge">{{ number_format($landingFacilities['largeRooms'], 0, ',', '.') }} ruang</span>
                            <svg class="landing-facility-art" viewBox="0 0 420 240" fill="none" aria-hidden="true">
                                <path d="M38 194h344" stroke="#DDF7E6" stroke-opacity="0.26"/>
                                <path d="M82 62h256v104H82z" fill="#003D1C" fill-opacity="0.82" stroke="#DDF7E6" stroke-opacity="0.18"/>
                                <path d="M82 62 210 24l128 38-128 32L82 62Z" fill="#005C28"/>
                                <path d="M114 92h192v20H114z" fill="#DDF7E6" fill-opacity="0.16"/>
                                <path d="M114 126h192v20H114z" fill="#DDF7E6" fill-opacity="0.12"/>
                                <path d="M188 166v28h44v-28" stroke="#DDF7E6" stroke-opacity="0.35" stroke-width="2"/>
                                <circle cx="330" cy="48" r="28" fill="#FFF500" fill-opacity="0.14"/>
                                <path d="M104 194v-16m212 16v-16" stroke="#DDF7E6" stroke-opacity="0.3" stroke-width="2"/>
                            </svg>
                            <span class="landing-media-label">Ilustrasi fasilitas</span>
                        </div>
                        <div class="landing-facility-body">
                            <div class="landing-facility-icon">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V8l7-4 7 4v13M9 21v-5h6v5M8 11h.01M12 11h.01M16 11h.01"/>
                                </svg>
                            </div>
                            <h3 class="landing-facility-title">Ruang Kapasitas Besar</h3>
                            <p class="landing-facility-description">
                                Ruangan berkapasitas besar untuk seminar, pelatihan, dan kegiatan kampus lainnya.
                            </p>
                            <div class="landing-facility-info">
                                <span>{{ number_format($landingFacilities['largeRooms'], 0, ',', '.') }} ruang</span>
                                <span>Kapasitas minimal 60 orang</span>
                            </div>
                            <a href="{{ route('facilities.index') }}" class="landing-card-link">
                                Lihat Fasilitas
                                <span class="landing-card-link__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </span>
                            </a>
                        </div>
                    </article>
                </div>

                @guest
                    <p class="landing-facilities-note mt-5 text-center">
                        Masuk ke akun UNCP Room untuk melihat detail dan ketersediaan fasilitas.
                    </p>
                @endguest
            </div>
        </section>

        {{-- CARA KERJA --}}
        <section id="panduan" class="landing-section landing-guide" aria-labelledby="guide-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="landing-section-heading" data-reveal>
                    <div class="max-w-2xl">
                        <p class="landing-eyebrow">
                            <span class="landing-eyebrow__dot"></span>
                            Panduan Reservasi
                        </p>
                        <h2 id="guide-title" class="landing-section-title">Cara Kerja</h2>
                        <p class="landing-section-description">
                            Tiga langkah sederhana untuk mengajukan reservasi ruangan di UNCP Room.
                        </p>
                    </div>
                </div>

                <div class="landing-steps mt-10">
                    <article class="landing-step-card" data-reveal>
                        <div class="landing-step-top">
                            <span class="landing-step-number">01</span>
                            <span class="landing-step-icon">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                        </div>
                        <h3 class="landing-step-title">Masuk ke Akun</h3>
                        <p class="landing-step-description">Gunakan akun UNCP Room yang sudah terverifikasi untuk memulai pengajuan.</p>
                    </article>

                    <article class="landing-step-card" data-reveal>
                        <div class="landing-step-top">
                            <span class="landing-step-number">02</span>
                            <span class="landing-step-icon">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z"/>
                                </svg>
                            </span>
                        </div>
                        <h3 class="landing-step-title">Pilih Ruangan dan Jadwal</h3>
                        <p class="landing-step-description">Temukan ruang dan waktu yang tersedia sesuai kebutuhan kegiatan Anda.</p>
                    </article>

                    <article class="landing-step-card" data-reveal>
                        <div class="landing-step-top">
                            <span class="landing-step-number">03</span>
                            <span class="landing-step-icon">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                            </span>
                        </div>
                        <h3 class="landing-step-title">Ajukan Reservasi</h3>
                        <p class="landing-step-description">Kirim pengajuan dan pantau status persetujuan langsung dari dashboard.</p>
                    </article>
                </div>

                <div class="landing-cta-band mt-12" data-reveal>
                    <div class="max-w-xl">
                        <p class="landing-eyebrow landing-eyebrow--light">
                            <span class="landing-eyebrow__dot"></span>
                            Siap Memulai?
                        </p>
                        <h3 class="mt-3 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            Kelola reservasi ruang kampus dalam satu alur.
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-white/70">
                            Masuk ke UNCP Room dan ajukan reservasi ruangan dengan cepat.
                        </p>
                    </div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="landing-btn landing-btn--accent">
                            Buka Dashboard
                            <svg class="landing-btn__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="landing-btn landing-btn--accent">
                            Mulai Masuk
                            <svg class="landing-btn__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                    @endauth
                </div>
            </div>
        </section>

        {{-- TENTANG --}}
        <section id="tentang" class="landing-section landing-about" aria-labelledby="about-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid items-center gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,.95fr)] lg:gap-16">
                    <div data-reveal>
                        <p class="landing-eyebrow">
                            <span class="landing-eyebrow__dot"></span>
                            Tentang
                        </p>
                        <h2 id="about-title" class="landing-section-title">Tentang UNCP Room</h2>
                        <p class="landing-about-description mt-5 max-w-xl">
                            UNCP Room adalah sistem informasi reservasi ruang kampus Universitas Cokroaminoto Palopo. Dirancang untuk mempermudah mahasiswa, dosen, dan pengelola kampus dalam menemukan, memesan, dan mengelola ruangan secara terpusat.
                        </p>

                        <ul class="mt-7 grid gap-3 sm:grid-cols-2">
                            <li class="landing-about-feature">
                                <span class="landing-about-feature__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 13 4 4L19 7"/>
                                    </svg>
                                </span>
                                Data ruangan terpusat
                            </li>
                            <li class="landing-about-feature">
                                <span class="landing-about-feature__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 13 4 4L19 7"/>
                                    </svg>
                                </span>
                                Pengajuan terkelola
                            </li>
                            <li class="landing-about-feature">
                                <span class="landing-about-feature__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 13 4 4L19 7"/>
                                    </svg>
                                </span>
                                Akses aman dan terverifikasi
                            </li>
                            <li class="landing-about-feature">
                                <span class="landing-about-feature__icon">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 13 4 4L19 7"/>
                                    </svg>
                                </span>
                                Informasi ketersediaan
                            </li>
                        </ul>
                    </div>

                    <div class="landing-about-panel" data-reveal>
                        <div class="landing-about-panel__glow" aria-hidden="true"></div>
                        <div class="landing-about-panel__inner">
                            <div class="landing-about-logo">
                                <img src="{{ $logoUrl }}" alt="Logo Universitas Cokroaminoto Palopo" width="64" height="64" class="h-16 w-16 object-contain" loading="lazy">
                            </div>
                            <p class="landing-about-kicker mt-5">Universitas Cokroaminoto Palopo</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-white">UNCP Room</p>
                            <p class="mt-1 text-[11px] uppercase tracking-[0.22em] text-white/70">SIRU UC Palopo</p>
                            <p class="mt-6 text-sm leading-relaxed text-white/70">
                                Sistem informasi reservasi ruang kampus untuk mendukung kegiatan akademik yang lebih tertata dan mudah diakses.
                            </p>
                            <div class="landing-about-panel__footer">
                                <span class="landing-about-panel__dot"></span>
                                Terintegrasi dengan data kampus
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- FOOTER --}}
    <footer class="landing-footer">
        <div class="mx-auto max-w-7xl px-4 pb-8 pt-16 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-[1.35fr_.8fr_.8fr_1fr]">
                <div>
                    <a href="{{ $siteUrl }}" class="landing-footer__brand" aria-label="UNCP Room — Beranda">
                        <span class="landing-footer__logo">
                            <img src="{{ $logoUrl }}" alt="Logo Universitas Cokroaminoto Palopo" width="40" height="40" class="h-10 w-10 object-contain" loading="lazy">
                        </span>
                        <span>
                            <span class="block text-base font-semibold text-white">UNCP Room</span>
                            <span class="mt-0.5 block text-[10px] uppercase tracking-[0.22em] text-white/55">SIRU UC Palopo</span>
                        </span>
                    </a>
                    <p class="mt-5 max-w-xs text-sm leading-relaxed text-white/65">
                        Sistem informasi reservasi ruang kampus Universitas Cokroaminoto Palopo.
                    </p>
                </div>

                <div>
                    <h2 class="landing-footer__heading">Navigasi</h2>
                    <ul class="mt-4 grid gap-2.5 text-sm">
                        <li><a href="#beranda" class="landing-footer__link">Beranda</a></li>
                        <li><a href="#fasilitas" class="landing-footer__link">Fasilitas</a></li>
                        <li><a href="#panduan" class="landing-footer__link">Panduan</a></li>
                        <li><a href="#tentang" class="landing-footer__link">Tentang</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="landing-footer__heading">Sistem</h2>
                    <ul class="mt-4 grid gap-2.5 text-sm">
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="landing-footer__link">Dashboard</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="landing-footer__link">Masuk</a></li>
                            <li><a href="{{ route('auth.register') }}" class="landing-footer__link">Registrasi Mahasiswa</a></li>
                        @endauth
                        <li><a href="{{ route('facilities.index') }}" class="landing-footer__link">Data Fasilitas</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="landing-footer__heading">Informasi</h2>
                    <p class="mt-4 text-sm leading-relaxed text-white/65">
                        Universitas Cokroaminoto Palopo<br>
                        Kota Palopo, Sulawesi Selatan
                    </p>
                    <div class="landing-footer__meta">
                        <span>Reservasi ruang kampus</span>
                        <span>Akses melalui browser</span>
                    </div>
                </div>
            </div>

            <div class="mt-12 flex flex-col gap-3 border-t border-white/10 pt-5 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} UNCP Room — Universitas Cokroaminoto Palopo.</p>
                <a href="#beranda" class="landing-footer__back">
                    Kembali ke atas
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                    </svg>
                </a>
            </div>
        </div>
    </footer>
</body>
</html>
