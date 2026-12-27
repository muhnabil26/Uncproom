@include('errors.branded', [
    'code' => 403,
    'tabTitle' => 'Akses Ditolak',
    'eyebrow' => 'Akses Ditolak',
    'heading' => 'Anda tidak memiliki akses',
    'description' => 'Halaman ini hanya dapat dibuka oleh pengguna dengan izin yang sesuai.',
    'tone' => 'danger',
    'primaryLabel' => 'Ke Beranda',
    'primaryUrl' => url('/'),
    'secondaryLabel' => 'Kembali ke Login',
    'secondaryUrl' => url('/login'),
])
