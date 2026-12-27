@include('errors.branded', [
    'code' => 404,
    'tabTitle' => 'Halaman Tidak Ditemukan',
    'eyebrow' => 'Tidak Ditemukan',
    'heading' => 'Halaman tidak ditemukan',
    'description' => 'Halaman yang Anda cari mungkin sudah dipindahkan atau tidak tersedia.',
    'tone' => 'info',
    'primaryLabel' => 'Ke Beranda',
    'primaryUrl' => url('/'),
    'secondaryLabel' => 'Kembali ke Login',
    'secondaryUrl' => url('/login'),
])
