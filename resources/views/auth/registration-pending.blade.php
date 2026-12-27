@extends('layouts.auth')

@section('title', 'Menunggu Persetujuan')

@section('content')
<style>
    @keyframes fade-in-up{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
    .animate-fade-in-up{animation:fade-in-up 0.6s cubic-bezier(0.16,1,0.3,1) forwards}
    @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:0.01ms!important}}
</style>
<div class="fixed inset-0 flex overflow-hidden">
    <div class="hidden lg:flex lg:w-1/2 h-full relative overflow-hidden bg-gradient-to-br from-[#102B22] via-[#102B22] to-[#1B4032]">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#087A43]/[10] blur-[120px]"></div>
        <div class="absolute bottom-[-5%] right-[-5%] w-[400px] h-[400px] rounded-full bg-[#087A43]/[8] blur-[100px]"></div>
        <div class="relative z-10 flex flex-col justify-center px-16 xl:px-20">
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-6">
                <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-12 h-12 object-contain rounded-xl shadow-lg">
                    <div><h1 class="text-2xl font-bold text-white tracking-tight">UNCP Room</h1><p class="text-xs text-white/50 uppercase tracking-widest font-medium">SIRU UC Palopo</p></div>
                </div>
            </div>
            <h2 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-5">Pendaftaran<br><span class="bg-gradient-to-r from-[#EABF26] to-[#D4A915] bg-clip-text text-transparent">Berhasil Dikirim.</span></h2>
            <p class="text-white/55 text-base leading-relaxed max-w-md">Akun Anda telah dibuat dan sedang menunggu persetujuan dari admin kampus. Anda akan mendapat pemberitahuan ketika akun siap digunakan.</p>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#087A43]/[30] to-transparent"></div>
    </div>
    <div class="w-full lg:w-1/2 h-full flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-md animate-fade-in-up">
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-10 h-10 object-contain rounded-xl">
                <div><h1 class="text-xl font-bold text-[#102B22]">UNCP Room</h1><p class="text-xs text-[#066536]/[80] uppercase tracking-widest">SIRU UC Palopo</p></div>
            </div>
            <div class="bg-white border border-[#E0E9E2] rounded-xl p-8 text-center shadow-sm mb-6">
                <div class="w-16 h-16 rounded-full bg-amber-50 border-2 border-amber-300 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-8 h-8 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-[#102B22] mb-2">Menunggu Persetujuan Admin</h3>
                <p class="text-sm text-[#64756B] leading-relaxed">Pendaftaran Anda sedang diproses oleh admin kampus. Silakan tunggu hingga akun Anda disetujui.</p>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-4 mb-6">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-blue-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-sm text-blue-700">Setelah disetujui, Anda akan menerima password sementara yang dapat digunakan untuk login pertama.</p>
                </div>
            </div>
            <div class="space-y-3">
                <a href="{{ route('login') }}" class="block w-full py-3 rounded-xl text-sm font-semibold text-center text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] transition-all duration-300">Kembali ke Halaman Masuk</a>
                <a href="{{ route('auth.register') }}" class="block w-full py-3 rounded-xl text-sm font-semibold text-center text-[#64756B] bg-white border border-[#E0E9E2] hover:bg-[#F5F8F5] transition-all duration-300">Daftarkan Ulang Akun Lain</a>
            </div>
            <div class="mt-8 text-center"><p class="text-xs text-[#8FA898]">© 2026 UNCP Room - SIRU UC Palopo</p></div>
        </div>
    </div>
</div>
@endsection
