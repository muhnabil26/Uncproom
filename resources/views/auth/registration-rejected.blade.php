@extends('layouts.auth')

@section('title', 'Pendaftaran Ditolak')

@section('content')
<style>
    @keyframes fade-in-up{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
    .animate-fade-in-up{animation:fade-in-up 0.6s cubic-bezier(0.16,1,0.3,1) forwards}
    @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:0.01ms!important}}
</style>
<div class="fixed inset-0 flex overflow-hidden">
    <div class="hidden lg:flex lg:w-1/2 h-full relative overflow-hidden bg-gradient-to-br from-[#102B22] via-[#102B22] to-[#1B4032]">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#087A43]/[10] blur-[120px]"></div>
        <div class="absolute bottom-[-5%] right-[-5%] w-[400px] h-[400px] rounded-full bg-[#B91C1C]/[12] blur-[100px]"></div>
        <div class="relative z-10 flex flex-col justify-center px-16 xl:px-20">
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-6">
                <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-12 h-12 object-contain rounded-xl shadow-lg">
                    <div><h1 class="text-2xl font-bold text-white tracking-tight">UNCP Room</h1><p class="text-xs text-white/50 uppercase tracking-widest font-medium">SIRU UC Palopo</p></div>
                </div>
            </div>
            <h2 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-5">Ada Masalah<br><span class="bg-gradient-to-r from-red-300 to-orange-300 bg-clip-text text-transparent">dengan Pendaftaran?</span></h2>
            <p class="text-white/55 text-base leading-relaxed max-w-md">Hubungi admin kampus untuk informasi lebih lanjut mengenai status pendaftaran Anda.</p>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#087A43]/[30] to-transparent"></div>
    </div>
    <div class="w-full lg:w-1/2 h-full flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-md animate-fade-in-up">
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-10 h-10 object-contain rounded-xl">
                <div><h1 class="text-xl font-bold text-[#102B22]">UNCP Room</h1><p class="text-xs text-[#066536]/[80] uppercase tracking-widest">SIRU UC Palopo</p></div>
            </div>
            <div class="bg-white border border-red-200 rounded-xl p-8 text-center shadow-sm mb-6">
                <div class="w-16 h-16 rounded-full bg-red-50 border-2 border-red-300 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-[#102B22] mb-2">Pendaftaran Ditolak</h3>
                @if(session('rejection_reason'))<p class="text-sm text-red-600 leading-relaxed mb-3">{!! nl2br(e(session('rejection_reason'))) !!}</p>@else<p class="text-sm text-[#64756B] leading-relaxed">Pendaftaran Anda tidak disetujui oleh admin kampus.</p>@endif
            </div>
            <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-4 mb-6">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                    <p class="text-sm text-amber-700">Jika Anda yakin data yang diisi sudah benar, silakan hubungi admin kampus atau daftarkan ulang dengan data yang valid.</p>
                </div>
            </div>
            <div class="space-y-3">
                <a href="{{ route('login') }}" class="block w-full py-3 rounded-xl text-sm font-semibold text-center text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] transition-all duration-300">Kembali ke Halaman Masuk</a>
                <a href="{{ route('auth.register') }}" class="block w-full py-3 rounded-xl text-sm font-semibold text-center text-[#64756B] bg-white border border-[#E0E9E2] hover:bg-[#F5F8F5] transition-all duration-300">Coba Daftarkan Ulang</a>
            </div>
            <div class="mt-8 text-center"><p class="text-xs text-[#8FA898]">© 2026 UNCP Room — SIRU UC Palopo</p></div>
        </div>
    </div>
</div>
@endsection
