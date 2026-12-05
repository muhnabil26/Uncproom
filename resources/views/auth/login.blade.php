@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<style>
    @keyframes float-1 {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(30px, -40px) scale(1.05); }
    }
    @keyframes float-2 {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(-20px, 30px) scale(0.95); }
    }
    @keyframes float-3 {
        0%, 100% { transform: translate(0, 0); }
        50% { transform: translate(15px, -20px); }
    }
    @keyframes fade-in-up {
        from { opacity: 0; transform: translateY(24px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes gradient-shift {
        0%, 100% { background-position: 0% 50%; }
        50%      { background-position: 100% 50%; }
    }
    .animate-float-1 { animation: float-1 8s ease-in-out infinite; }
    .animate-float-2 { animation: float-2 10s ease-in-out infinite; }
    .animate-float-3 { animation: float-3 6s ease-in-out infinite; }
    .animate-fade-in-up { animation: fade-in-up 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    .gradient-slow { animation: gradient-shift 8s ease infinite; background-size: 200% 200%; }

    [x-cloak] { display: none !important; }

    select option { background: #FFFFFF; color: #102B22; }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>

<div class="fixed inset-0 flex overflow-hidden">

    {{-- LEFT: Branding panel (Deep Forest) --}}
    <div class="hidden lg:flex lg:w-1/2 h-full relative overflow-hidden bg-gradient-to-br from-[#102B22] via-[#102B22] to-[#1B4032]">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#087A43]/[10] blur-[120px] animate-float-1"></div>
        <div class="absolute bottom-[-5%] right-[-5%] w-[400px] h-[400px] rounded-full bg-[#087A43]/[8] blur-[100px] animate-float-2"></div>
        <div class="absolute top-[40%] left-[20%] w-[200px] h-[200px] rounded-full bg-[#087A43]/[8] blur-[80px] animate-float-3"></div>

        <div class="absolute inset-0 opacity-[0.06]" style="background-image: url(&quot;data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h40v40H0z' fill='none' stroke='%23EABF26' stroke-width='0.5'/%3E%3C/svg%3E&quot;);"></div>

        <div class="relative z-10 flex flex-col justify-center px-16 xl:px-20">
            {{-- Logo --}}
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-6">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-12 h-12 object-contain rounded-xl shadow-lg">
                    <div>
                        <h1 class="text-2xl font-bold text-white tracking-tight">UNCP Room</h1>
                        <p class="text-xs text-white/50 uppercase tracking-widest font-medium">SIRU UC Palopo</p>
                    </div>
                </div>
            </div>

            {{-- Headline --}}
            <h2 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-5">
                Ruang Kampus,<br>
                <span class="bg-gradient-to-r from-[#EABF26] to-[#D4A915] bg-clip-text text-transparent">Kini Lebih Mudah Dikelola.</span>
            </h2>

            <p class="text-white/55 text-base leading-relaxed max-w-md mb-12">
                Sistem reservasi ruangan kampus terintegrasi. Pesan, kelola, dan pantau ketersediaan ruang perkuliahan dalam satu platform modern.
            </p>

            {{-- Feature chips --}}
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Jadwal Real-time
                </div>
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Verifikasi QR
                </div>
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Multi-role Access
                </div>
            </div>
        </div>

        {{-- Bottom accent line --}}
        <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#087A43]/[30] to-transparent"></div>
    </div>

    {{-- RIGHT: Login card --}}
    <div class="w-full lg:w-1/2 h-full flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-md animate-fade-in-up">

            {{-- Mobile logo --}}
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-10 h-10 object-contain rounded-xl">
                <div>
                    <h1 class="text-xl font-bold text-[#102B22]">UNCP Room</h1>
                    <p class="text-xs text-[#066536]/[80] uppercase tracking-widest">SIRU UC Palopo</p>
                </div>
            </div>

            {{-- Greeting --}}
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-[#102B22] mb-1.5">Selamat Datang Kembali</h2>
                <p class="text-sm text-[#64756B]">Masuk ke akun Anda untuk melanjutkan.</p>
            </div>

            {{-- Error display --}}
            @if ($errors->any())
            <div class="mb-6 bg-red-500/10 border border-red-500/20 rounded-xl px-4 py-3">
                <ul class="text-sm text-red-500 space-y-1">
                    @foreach ($errors->all() as $err)
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $err }}
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- TABS --}}
            <div class="bg-white border border-[#E0E9E2] rounded-xl p-1 flex mb-6 relative shadow-sm">
                <div id="tab-indicator" class="absolute top-1 left-1 w-[calc(50%-4px)] h-[calc(100%-8px)] bg-[#087A43] rounded-lg shadow-md shadow-[#087A43]/[30] transition-all duration-300 ease-out"></div>

                <button type="button" id="tab-staff-btn" onclick="switchTab('staff')"
                    class="relative z-10 flex-1 py-2.5 text-sm font-semibold text-center transition-colors duration-200 text-white">
                    Dosen & Admin
                </button>
                <button type="button" id="tab-student-btn" onclick="switchTab('student')"
                    class="relative z-10 flex-1 py-2.5 text-sm font-semibold text-center transition-colors duration-200 text-[#64756B] hover:text-[#102B22]">
                    Mahasiswa
                </button>
            </div>

            {{-- STAFF FORM --}}
            <form method="POST" action="{{ route('login') }}" id="form-staff" autocomplete="off"
                  class="transition-all duration-300">
                @csrf
                <input type="hidden" name="login_type" value="staff">

                {{-- Email --}}
                <div class="mb-4">
                    <label for="email" class="block text-sm font-medium text-[#64756B] mb-1.5">Email</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                            placeholder="nama@uncok.ac.id"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                    </div>
                    @error('email') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Password --}}
                <div class="mb-4">
                    <label for="password-staff" class="block text-sm font-medium text-[#64756B] mb-1.5">Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password-staff" required
                            placeholder="••••••••"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password-staff', this)"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Remember + Forgot --}}
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#E0E9E2] bg-white text-[#087A43] focus:ring-[#087A43]/[30] focus:ring-offset-0 cursor-pointer">
                        <span class="text-sm text-[#64756B] group-hover:text-[#102B22] transition-colors">Ingat saya</span>
                    </label>
                </div>

                {{-- Submit --}}
                <button type="submit" id="btn-staff"
                    class="w-full py-3 rounded-xl text-sm font-semibold text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] hover:shadow-[#066536]/[35] transition-all duration-300 active:scale-[0.98]">
                    Masuk
                </button>
            </form>

            {{-- STUDENT FORM --}}
            <form method="POST" action="{{ route('login') }}" id="form-student" autocomplete="off"
                  class="transition-all duration-300 hidden">
                @csrf
                <input type="hidden" name="login_type" value="student">

                {{-- NIM --}}
                <div class="mb-4">
                    <label for="nim" class="block text-sm font-medium text-[#64756B] mb-1.5">NIM</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                            </svg>
                        </div>
                        <input type="text" name="nim" id="nim" value="{{ old('nim') }}" required autocomplete="off"
                            placeholder="10 digit NIM" maxlength="10" inputmode="numeric" pattern="[0-9]*"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                    </div>
                    @error('nim') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Password --}}
                <div class="mb-4">
                    <label for="password-student" class="block text-sm font-medium text-[#64756B] mb-1.5">Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password-student" required minlength="6"
                            placeholder="••••••••"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password-student', this)"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Remember --}}
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#E0E9E2] bg-white text-[#087A43] focus:ring-[#087A43]/[30] focus:ring-offset-0 cursor-pointer">
                        <span class="text-sm text-[#64756B] group-hover:text-[#102B22] transition-colors">Ingat saya</span>
                    </label>
                </div>

                {{-- Submit --}}
                <button type="submit" id="btn-student"
                    class="w-full py-3 rounded-xl text-sm font-semibold text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] hover:shadow-[#066536]/[35] transition-all duration-300 active:scale-[0.98]">
                    Masuk sebagai Mahasiswa
                </button>
            </form>

            {{-- Footer --}}
            <div class="mt-8 text-center">
                <p class="text-xs text-[#64756B] mb-2">© 2026 UNCP Room — SIRU UC Palopo</p>
                <p class="text-xs text-white/55">
                    Belum punya akun?
                    <a href="{{ route('auth.register') }}" class="text-[#066536] hover:text-[#087A43] font-medium transition-colors">Daftar sekarang</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    'use strict';

    var STAFF_BTN = document.getElementById('tab-staff-btn');
    var STUDENT_BTN = document.getElementById('tab-student-btn');
    var INDICATOR = document.getElementById('tab-indicator');
    var STAFF_FORM = document.getElementById('form-staff');
    var STUDENT_FORM = document.getElementById('form-student');
    var NIM_INPUT = document.getElementById('nim');

    function switchTab(tab) {
        if (tab === 'staff') {
            if (INDICATOR) INDICATOR.style.transform = 'translateX(0)';
            if (STAFF_BTN) {
                STAFF_BTN.classList.remove('text-[#64756B]');
                STAFF_BTN.classList.add('text-white');
            }
            if (STUDENT_BTN) {
                STUDENT_BTN.classList.remove('text-white');
                STUDENT_BTN.classList.add('text-[#64756B]');
            }
            if (STAFF_FORM) { STAFF_FORM.classList.remove('hidden'); STAFF_FORM.style.opacity = '1'; STAFF_FORM.style.transform = 'translateY(0)'; }
            if (STUDENT_FORM) { STUDENT_FORM.classList.add('hidden'); STUDENT_FORM.style.opacity = '0'; STUDENT_FORM.style.transform = 'translateY(8px)'; }
        } else {
            if (INDICATOR) INDICATOR.style.transform = 'translateX(100%)';
            if (STUDENT_BTN) {
                STUDENT_BTN.classList.remove('text-[#64756B]');
                STUDENT_BTN.classList.add('text-white');
            }
            if (STAFF_BTN) {
                STAFF_BTN.classList.remove('text-white');
                STAFF_BTN.classList.add('text-[#64756B]');
            }
            if (STUDENT_FORM) { STUDENT_FORM.classList.remove('hidden'); STUDENT_FORM.style.opacity = '1'; STUDENT_FORM.style.transform = 'translateY(0)'; }
            if (STAFF_FORM) { STAFF_FORM.classList.add('hidden'); STAFF_FORM.style.opacity = '0'; STAFF_FORM.style.transform = 'translateY(8px)'; }
        }
    }

    window.switchTab = switchTab;

    window.togglePassword = function(inputId, btn) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        var eyeOpen = btn.querySelector('.eye-open');
        var eyeClosed = btn.querySelector('.eye-closed');
        if (eyeOpen && eyeClosed) {
            eyeOpen.classList.toggle('hidden', isPassword);
            eyeClosed.classList.toggle('hidden', !isPassword);
        }
    };

    switchTab('staff');

    var params = new URLSearchParams(window.location.search);
    if (params.get('tab') === 'student') {
        switchTab('student');
        if (NIM_INPUT) NIM_INPUT.focus();
    }
})();
</script>
@endpush
