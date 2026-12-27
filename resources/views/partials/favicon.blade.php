@php
    $faviconVersion = filemtime(public_path('favicon.ico'));
    $faviconPngVersion = filemtime(public_path('images/favicon-32x32.png'));
    $appleTouchIconVersion = filemtime(public_path('images/icons/icon-192x192.png'));
@endphp
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}?v={{ $faviconPngVersion }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}?v={{ $faviconPngVersion }}">
<link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/favicon-48x48.png') }}?v={{ $faviconPngVersion }}">
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ $faviconVersion }}" sizes="any">
<link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ $faviconVersion }}">
<link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192x192.png') }}?v={{ $appleTouchIconVersion }}">
