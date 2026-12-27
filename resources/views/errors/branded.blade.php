@php
    $code = $code ?? 500;
    $tabTitle = $tabTitle ?? 'Terjadi Kesalahan';
    $eyebrow = $eyebrow ?? 'Terjadi Kesalahan';
    $heading = $heading ?? 'Terjadi kesalahan';
    $description = $description ?? 'Silakan coba lagi beberapa saat lagi.';
    $tone = $tone ?? 'danger';
    $primaryLabel = $primaryLabel ?? 'Ke Beranda';
    $primaryUrl = $primaryUrl ?? url('/');
    $secondaryLabel = $secondaryLabel ?? null;
    $secondaryUrl = $secondaryUrl ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#002B14">
    <meta name="robots" content="noindex">
    <title>UNCP Room — {{ $tabTitle }}</title>
    @include('partials.favicon')
    <style>
        :root {
            color-scheme: light;
            --brand: #00923F;
            --brand-dark: #007A35;
            --brand-deep: #002B14;
            --accent: #FFF500;
            --surface: #FFFFFF;
            --canvas: #F3FAF5;
            --text: #102B22;
            --muted: #5B6F64;
            --border: #D8E9DE;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px;
            background:
                radial-gradient(circle at 12% 12%, rgba(255, 245, 0, 0.18), transparent 28%),
                radial-gradient(circle at 88% 86%, rgba(0, 146, 63, 0.12), transparent 30%),
                var(--canvas);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .error-card {
            width: min(100%, 520px);
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 24px;
            background: var(--surface);
            box-shadow: 0 24px 60px rgba(0, 43, 20, 0.12);
        }

        .error-card__accent {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            height: 5px;
        }

        .error-card__accent span:nth-child(1) {
            background: var(--brand);
        }

        .error-card__accent span:nth-child(2) {
            background: var(--accent);
        }

        .error-card__accent span:nth-child(3) {
            background: #D8221B;
        }

        .error-card__body {
            padding: clamp(28px, 7vw, 48px);
            text-align: center;
        }

        .error-card__logo {
            width: 76px;
            height: auto;
            margin: 0 auto 22px;
            display: block;
        }

        .error-card__code {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            padding: 7px 12px;
            border: 1px solid #F4D8A8;
            border-radius: 999px;
            background: #FFF8E7;
            color: #8A5A00;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .error-card__code::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #D99A00;
        }

        .error-card__code--danger {
            border-color: #F3C8C5;
            background: #FFF4F3;
            color: #A02922;
        }

        .error-card__code--danger::before {
            background: #D8221B;
        }

        .error-card__code--info {
            border-color: #C3E7D0;
            background: #F0FAF4;
            color: #006B2D;
        }

        .error-card__code--info::before {
            background: var(--brand);
        }

        h1 {
            margin: 0;
            color: var(--brand-deep);
            font-size: clamp(1.6rem, 5vw, 2rem);
            line-height: 1.15;
            letter-spacing: -0.025em;
        }

        p {
            margin: 14px auto 0;
            max-width: 36ch;
            color: var(--muted);
            font-size: 0.95rem;
            line-height: 1.65;
        }

        .error-card__actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 28px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 20px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform 150ms ease, background-color 150ms ease, border-color 150ms ease;
        }

        .button:focus-visible {
            outline: 3px solid rgba(0, 146, 63, 0.3);
            outline-offset: 3px;
        }

        .button--primary {
            background: var(--brand-dark);
            color: #FFFFFF;
        }

        .button--primary:hover {
            background: var(--brand-deep);
            transform: translateY(-1px);
        }

        .button--secondary {
            border: 1px solid var(--border);
            background: #FFFFFF;
            color: var(--brand-deep);
        }

        .button--secondary:hover {
            border-color: #B9D9C4;
            background: #F7FBF8;
        }

        .error-card__note {
            margin-top: 24px;
            color: #7A8B81;
            font-size: 0.75rem;
            line-height: 1.5;
        }

        @media (prefers-reduced-motion: reduce) {
            .button {
                transition: none;
            }
        }
    </style>
</head>
<body>
    <main class="error-card" role="main" aria-labelledby="error-title">
        <div class="error-card__accent" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="error-card__body">
            <img
                class="error-card__logo"
                src="{{ asset('images/uncp-logo.png') }}"
                alt="Logo Universitas Cokroaminoto Palopo"
                width="76"
                height="75"
            >

            <div class="error-card__code error-card__code--{{ $tone }}">{{ $code }} · {{ $eyebrow }}</div>

            <h1 id="error-title">{{ $heading }}</h1>
            <p>{{ $description }}</p>

            <div class="error-card__actions">
                <a class="button button--primary" href="{{ $primaryUrl }}">{{ $primaryLabel }}</a>
                @if ($secondaryLabel && $secondaryUrl)
                    <a class="button button--secondary" href="{{ $secondaryUrl }}">{{ $secondaryLabel }}</a>
                @endif
            </div>

            <p class="error-card__note">
                UNCP Room · Sistem Reservasi Ruang Kampus
            </p>
        </div>
    </main>
</body>
</html>
