<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNCP Room — Kode Verifikasi Reservasi</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="max-w-md w-full">
        @if($status === 'valid')
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="600 px-6 py-4 text-center">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center mx-auto mb-2">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h1 class="text-xl font-bold text-[#102B22]">Reservasi Valid</h1>
                    <p class="text-green-100 text-sm mt-1">Kode QR sah dan dapat digunakan</p>
                </div>

                <div class="p-6 space-y-4">
                    <div class="aspect-square bg-white border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center">
                        <img src="{{ route('qr.generate', $token) }}"
                             alt="QR Code"
                             class="w-48 h-48 object-contain">
                    </div>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-[#8FA898]">Ruangan</span>
                            <span class="font-semibold text-[#102B22]">{{ $data['room'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8FA898]">Gedung</span>
                            <span class="font-semibold text-[#102B22]">{{ $data['building'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8FA898]">Tanggal</span>
                            <span class="font-semibold text-[#102B22]">{{ $data['date'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8FA898]">Waktu</span>
                            <span class="font-semibold text-[#102B22]">{{ $data['start_time'] }} – {{ $data['end_time'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8FA898]">Status</span>
                            <span class="px-2 py-1 100 text-green-800 rounded text-xs font-medium">Disetujui</span>
                        </div>
                    </div>

                    @if($timeState === 'past')
                        <div class="border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800">
                            Waktu reservasi telah lewat. Harap pastikan penggunaan sesuai jadwal.
                        </div>
                    @elseif($timeState === 'soon')
                        <div class="bg-[#FFFFFF] border border-[rgba(226,232,240,0.9)] rounded-lg p-3 text-sm text-[#066536]">
                            Reservasi akan dimulai dalam waktu dekat.
                        </div>
                    @endif
                </div>
            </div>

        @elseif($status === 'not_found')
            <div class="bg-white rounded-xl shadow-lg p-8 text-center">
                <div class="w-16 h-16 100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-[#102B22] mb-2">QR Tidak Dikenal</h1>
                <p class="text-[#64756B] mb-6">Kode verifikasi yang Anda scan tidak valid atau sudah tidak aktif.</p>
                <a href="{{ route('login') }}" class="inline-block px-6 py-2 bg-[#087A43] text-white rounded-lg hover:bg-[#066536] transition-colors">
                    Kembali ke Login
                </a>
            </div>

        @elseif($status === 'invalid_status')
            <div class="bg-white rounded-xl shadow-lg p-8 text-center">
                <div class="w-16 h-16 bg-[#FFFFFF] rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-[#64756B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-[#102B22] mb-2">Reservasi Tidak Valid</h1>
                <p class="text-[#64756B] mb-2">Status reservasi saat ini: <strong>{{ $message }}</strong></p>
                <p class="text-sm text-[#8FA898] mb-6">QR code hanya berlaku untuk reservasi dengan status disetujui.</p>
            </div>
        @endif
    </div>
</body>
</html>
