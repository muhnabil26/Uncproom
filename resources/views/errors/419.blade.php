@include('errors.branded', [
    'code' => 419,
    'tabTitle' => 'Sesi Berakhir',
    'eyebrow' => 'Sesi Berakhir',
    'heading' => 'Sesi Anda telah berakhir',
    'description' => 'Halaman login sudah kedaluwarsa. Silakan kembali ke halaman login untuk melanjutkan.',
    'tone' => 'warning',
    'primaryLabel' => 'Kembali ke Login',
    'primaryUrl' => url('/login'),
    'secondaryLabel' => 'Ke Beranda',
    'secondaryUrl' => url('/'),
])
