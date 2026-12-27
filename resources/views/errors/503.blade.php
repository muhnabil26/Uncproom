@include('errors.branded', [
    'code' => 503,
    'tabTitle' => 'Dalam Pemeliharaan',
    'eyebrow' => 'Pemeliharaan',
    'heading' => 'Layanan sedang dalam pemeliharaan',
    'description' => 'UNCP Room sedang tidak tersedia sementara. Silakan coba lagi nanti.',
    'tone' => 'warning',
    'primaryLabel' => 'Coba Lagi',
    'primaryUrl' => url('/'),
])
