<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UNCP Room — Offline</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center px-4">
    <div class="max-w-md w-full text-center space-y-6">
        <div class="w-24 h-24 bg-[#E8F5ED] rounded-full flex items-center justify-center mx-auto">
            <svg class="w-12 h-12 text-[#066536]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M4.293 19.707a9 9 0 010-12.728m0 0l2.829-2.829m-2.829 2.829L3 3" />
            </svg>
        </div>
        
        <h1 class="text-3xl font-bold text-[#102B22]">Anda Sedang Offline</h1>
        <p class="text-[#64756B]">
            Tidak ada koneksi internet saat ini. Beberapa fitur UNCP Room memerlukan koneksi online.
        </p>
        
        <div class="border border-yellow-200 rounded-lg p-4 text-left">
            <h3 class="font-medium text-yellow-800 mb-2">Fitur yang Tersedia Saat Offline:</h3>
            <ul class="text-sm text-yellow-700 space-y-1">
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    Melihat data yang sudah dimuat
                </li>
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    Memindai QR Code
                </li>
            </ul>
            
            <h3 class="font-medium text-red-700 mb-2 mt-4">Fitur yang TIDAK Tersedia:</h3>
            <ul class="text-sm text-red-600 space-y-1">
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    Mengajukan reservasi baru
                </li>
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    Menyetujui atau menolak reservasi
                </li>
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    Mengunduh laporan PDF/Excel
                </li>
            </ul>
        </div>
        
        <button onclick="window.location.reload()" 
                class="inline-flex items-center px-6 py-3 bg-[#087A43] text-white font-medium rounded-lg hover:bg-[#066536] transition-colors">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Coba Lagi
        </button>
        
        <p class="text-xs text-[#8FA898]">
            Install aplikasi untuk pengalaman yang lebih baik
        </p>
    </div>
</body>
</html>
