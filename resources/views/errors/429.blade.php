@include('errors.branded', [
    'code' => 429,
    'tabTitle' => 'Terlalu Banyak Percobaan',
    'eyebrow' => 'Batas Percobaan',
    'heading' => 'Terlalu banyak percobaan',
    'description' => 'Silakan tunggu beberapa saat sebelum mencoba lagi.',
    'tone' => 'warning',
    'primaryLabel' => 'Kembali ke Login',
    'primaryUrl' => url('/login'),
    'secondaryLabel' => 'Ke Beranda',
    'secondaryUrl' => url('/'),
])
