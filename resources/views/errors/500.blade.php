@include('errors.branded', [
    'code' => 500,
    'tabTitle' => 'Kesalahan Server',
    'eyebrow' => 'Kesalahan Server',
    'heading' => 'Terjadi kesalahan pada server',
    'description' => 'Kami tidak dapat memproses permintaan Anda saat ini. Silakan coba lagi beberapa saat lagi.',
    'tone' => 'danger',
    'primaryLabel' => 'Ke Beranda',
    'primaryUrl' => url('/'),
    'secondaryLabel' => 'Kembali ke Login',
    'secondaryUrl' => url('/login'),
])
