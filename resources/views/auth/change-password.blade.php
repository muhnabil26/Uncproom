@extends('layouts.auth')

@section('title', 'Ubah Password')

@section('content')
<style>
    @keyframes fade-in-up{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
    .animate-fade-in-up{animation:fade-in-up 0.6s cubic-bezier(0.16,1,0.3,1) forwards}
    [x-cloak]{display:none!important}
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
                    </div>
                    <div><h1 class="text-2xl font-bold text-white tracking-tight">UNCP Room</h1><p class="text-xs text-white/50 uppercase tracking-widest font-medium">SIRU UC Palopo</p></div>
                </div>
            </div>
            <h2 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-5">Atur Password<br><span class="bg-gradient-to-r from-[#EABF26] to-[#D4A915] bg-clip-text text-transparent">Akun Anda.</span></h2>
            <p class="text-white/55 text-base leading-relaxed max-w-md mb-12">Untuk keamanan, silakan atur password baru Anda sekarang. Password harus memiliki minimal 6 karakter.</p>
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>Minimal 6 Karakter
                </div>
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>Enkripsi Kuat
                </div>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#087A43]/[30] to-transparent"></div>
    </div>
    <div class="w-full lg:w-1/2 h-full flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-md animate-fade-in-up">
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
                <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-10 h-10 object-contain rounded-xl">
                <div><h1 class="text-xl font-bold text-[#102B22]">UNCP Room</h1><p class="text-xs text-[#066536]/[80] uppercase tracking-widest">SIRU UC Palopo</p></div>
            </div>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-[#102B22] mb-1.5">Atur Password Baru</h2>
                <p class="text-sm text-[#64756B]">Password minimum 6 karakter. Pastikan password kuat dan tidak mudah ditebak.</p>
            </div>
            @if(session('status')==='password_changed')
            <div class="mb-6 bg-green-500/10 border border-green-500/20 rounded-xl px-4 py-3">
                <p class="text-sm text-green-700">
                    <svg class="w-4 h-4 inline mr-1.5 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Password berhasil diubah. Selamat datang!
                </p>
            </div>@endif
            @if($errors->any())
            <div class="mb-6 bg-red-500/10 border border-red-500/20 rounded-xl px-4 py-3">
                <ul class="text-sm text-red-500 space-y-1">@foreach($errors->all() as $err)<li class="flex items-start gap-2"><svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $err }}</li>@endforeach</ul>
            </div>@endif
            <form method="POST" action="{{ route('auth.change-password.update') }}" autocomplete="off" id="change-password-form">
                @csrf
                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-[#64756B] mb-1.5">Password Baru</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input type="password" name="password" id="password" required minlength="6" placeholder="Minimal 6 karakter"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    <x-password-strength input-id="password" />
                    @error('password') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="mb-6">
                    <label for="password_confirmation" class="block text-sm font-medium text-[#64756B] mb-1.5">Konfirmasi Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="6" placeholder="Ulangi password baru"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password_confirmation', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    @error('password_confirmation') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] hover:shadow-[#066536]/[35] transition-all duration-300 active:scale-[0.98]">Simpan Password Baru</button>
            </form>
            <div class="mt-8 text-center"><p class="text-xs text-white/55">© 2026 UNCP Room — SIRU UC Palopo</p></div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>(function(){window.togglePassword=function(i,b){var e=document.getElementById(i);if(!e)return;var p=e.type==='password';e.type=p?'text':'password';var o=b.querySelector('.eye-open'),c=b.querySelector('.eye-closed');if(o&&c){o.classList.toggle('hidden',p);c.classList.toggle('hidden',!p)}}})();</script>
@endpush
