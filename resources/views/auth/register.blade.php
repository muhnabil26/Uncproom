@extends('layouts.auth')

@section('title', 'Daftar Mahasiswa')

@section('content')
<style>
    @keyframes float-1 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(30px,-40px) scale(1.05)} }
    @keyframes float-2 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(-20px,30px) scale(0.95)} }
    @keyframes fade-in-up { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
    .animate-float-1 { animation: float-1 8s ease-in-out infinite }
    .animate-float-2 { animation: float-2 10s ease-in-out infinite }
    .animate-fade-in-up { animation: fade-in-up 0.6s cubic-bezier(0.16,1,0.3,1) forwards }
    [x-cloak]{display:none!important}
    select option { background:#FFFFFF; color:#29332D }
    @media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:0.01ms!important;transition-duration:0.01ms!important}}
</style>

<div class="fixed inset-0 flex overflow-hidden">

    {{-- LEFT: Branding panel (Deep Forest) --}}
    <div class="hidden lg:flex lg:w-1/2 h-full relative overflow-hidden bg-gradient-to-br from-[#102B22] via-[#102B22] to-[#1B4032]">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#087A43]/[10] blur-[120px] animate-float-1"></div>
        <div class="absolute bottom-[-5%] right-[-5%] w-[400px] h-[400px] rounded-full bg-[#087A43]/[8] blur-[100px] animate-float-2"></div>
        <div class="absolute inset-0 opacity-[0.06]" style="background-image:url(&quot;data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h40v40H0z' fill='none' stroke='%23EABF26' stroke-width='0.5'/%3E%3C/svg%3E&quot;)"></div>
        <div class="relative z-10 flex flex-col justify-center px-16 xl:px-20">
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-6">
                <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-12 h-12 object-contain rounded-xl shadow-lg">
                    <div>
                        <h1 class="text-2xl font-bold text-white tracking-tight">UNCP Room</h1>
                        <p class="text-xs text-white/50 uppercase tracking-widest font-medium">SIRU UC Palopo</p>
                    </div>
                </div>
            </div>
            <h2 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-5">
                Daftar Akun<br><span class="bg-gradient-to-r from-[#EABF26] to-[#D4A915] bg-clip-text text-transparent">Mahasiswa UNCP.</span>
            </h2>
            <p class="text-white/55 text-base leading-relaxed max-w-md mb-12">
                Isi formulir pendaftaran di bawah ini. Akun Anda akan langsung aktif dan dapat digunakan untuk masuk ke sistem.
            </p>
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Akun Otomatis Aktif
                </div>
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 border border-white/15 text-sm text-[#EEF5EF] shadow-sm">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>Password Minimal 6 Karakter
                </div>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#087A43]/[30] to-transparent"></div>
    </div>

    {{-- RIGHT: Registration card --}}
    <div class="w-full lg:w-1/2 h-full flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-md animate-fade-in-up">
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
                <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-10 h-10 object-contain rounded-xl">
                <div><h1 class="text-xl font-bold text-[#102B22]">UNCP Room</h1><p class="text-xs text-[#066536]/[80] uppercase tracking-widest">SIRU UC Palopo</p></div>
            </div>

            <div class="mb-8">
                <h2 class="text-2xl font-bold text-[#102B22] mb-1.5">Pendaftaran Mahasiswa</h2>
                <p class="text-sm text-[#64756B]">Lengkapi data diri Anda. Akun akan langsung aktif setelah pendaftaran berhasil.</p>
            </div>

            @if (session('success'))
            <div class="mb-6 bg-green-500/10 border border-green-500/20 rounded-xl px-4 py-3">
                <p class="text-sm text-green-700">
                    <svg class="w-4 h-4 inline mr-1.5 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('success') }}
                </p>
            </div>@endif

            @if ($errors->any())
            <div class="mb-6 bg-red-500/10 border border-red-500/20 rounded-xl px-4 py-3">
                <ul class="text-sm text-red-500 space-y-1">
                    @foreach ($errors->all() as $err)
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $err }}
                    </li>@endforeach
                </ul>
            </div>@endif

            <form method="POST" action="{{ route('auth.register.store') }}" autocomplete="off" id="registration-form">
                @csrf

                {{-- Nama Lengkap --}}
                <div class="mb-4">
                    <label for="nama" class="block text-sm font-medium text-[#64756B] mb-1.5">Nama Lengkap</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <input type="text" name="nama" id="nama" value="{{ old('nama') }}" required placeholder="Nama lengkap sesuai KRS"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                    </div>
                    @error('nama') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- NIM --}}
                <div class="mb-4">
                    <label for="nim" class="block text-sm font-medium text-[#64756B] mb-1.5">NIM</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                        </div>
                        <input type="text" name="nim" id="nim" value="{{ old('nim') }}" required autocomplete="off" placeholder="10 digit NIM" maxlength="10" inputmode="numeric" pattern="[0-9]*"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                    </div>
                    @error('nim') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Fakultas --}}
                <div class="mb-4">
                    <label for="fakultas" class="block text-sm font-medium text-[#64756B] mb-1.5">Fakultas</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                        <select name="fakultas" id="fakultas" required onchange="onFakultasChange(this.value)"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm appearance-none focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200 cursor-pointer">
                            <option value="" class="bg-[#FFFFFF] text-[#102B22]">— Pilih Fakultas —</option>
                            <option value="Matematika" {{ old('fakultas')==='Matematika'?'selected':'' }}>Matematika</option>
                            <option value="Bahasa Indonesia" {{ old('fakultas')==='Bahasa Indonesia'?'selected':'' }}>Bahasa Indonesia</option>
                            <option value="Informatika" {{ old('fakultas')==='Informatika'?'selected':'' }}>Informatika</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none"><svg class="w-4 h-4 text-white/55" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg></div>
                    </div>
                    @error('fakultas') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Program Studi (conditional, Informatika only) --}}
                <div id="program-studi-group" class="mb-4 hidden">
                    <label for="program_studi" class="block text-sm font-medium text-[#64756B] mb-1.5">Program Studi</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        </div>
                        <select name="program_studi" id="program_studi"
                            class="w-full pl-11 pr-4 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm appearance-none focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200 cursor-pointer">
                            <option value="" class="bg-[#FFFFFF] text-[#102B22]">— Pilih Program Studi —</option>
                            <option value="Sistem Informasi Geografis" {{ old('program_studi')==='Sistem Informasi Geografis'?'selected':'' }}>Sistem Informasi Geografis (SIG)</option>
                            <option value="Multimedia" {{ old('program_studi')==='Multimedia'?'selected':'' }}>Multimedia</option>
                            <option value="Web Development" {{ old('program_studi')==='Web Development'?'selected':'' }}>Web Development</option>
                            <option value="Rekayasa Perangkat Lunak" {{ old('program_studi')==='Rekayasa Perangkat Lunak'?'selected':'' }}>Rekayasa Perangkat Lunak (RPL)</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none"><svg class="w-4 h-4 text-white/55" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg></div>
                    </div>
                    @error('program_studi') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Password --}}
                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-[#64756B] mb-1.5">Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input type="password" name="password" id="password" required minlength="6" placeholder="Minimal 6 karakter"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password', this)"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    <x-password-strength input-id="password" />
                    @error('password') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Confirm Password --}}
                <div class="mb-6">
                    <label for="password_confirmation" class="block text-sm font-medium text-[#64756B] mb-1.5">Konfirmasi Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-white/55 group-focus-within:text-[#087A43] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="6" placeholder="Ulangi password"
                            class="w-full pl-11 pr-11 py-3 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] transition-all duration-200">
                        <button type="button" onclick="togglePassword('password_confirmation', this)"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-white/55 hover:text-[#102B22] transition-colors">
                            <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    @error('password_confirmation') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold text-white bg-[#087A43] hover:bg-[#066536] shadow-lg shadow-[#087A43]/[25] hover:shadow-[#066536]/[35] transition-all duration-300 active:scale-[0.98]">
                    Daftar Sekarang
                </button>
            </form>

            <div class="mt-8 text-center">
                <p class="text-xs text-[#64756B]">Sudah punya akun?
                    <a href="{{ route('login') }}" class="text-[#066536] hover:text-[#087A43] font-medium transition-colors">Masuk di sini</a>
                </p>
                <p class="text-xs text-white/55 mt-2">© 2026 UNCP Room — SIRU UC Palopo</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
    var FAKULTAS_SELECT = document.getElementById('fakultas');
    var PROGRAM_GROUP   = document.getElementById('program-studi-group');
    var PROGRAM_SELECT  = document.getElementById('program_studi');

    window.onFakultasChange = function(v) {
        if (!PROGRAM_GROUP || !PROGRAM_SELECT) return;
        if (v === 'Informatika') {
            PROGRAM_GROUP.classList.remove('hidden');
            PROGRAM_SELECT.setAttribute('required', 'required');
        } else {
            PROGRAM_GROUP.classList.add('hidden');
            PROGRAM_SELECT.removeAttribute('required');
            PROGRAM_SELECT.value = '';
        }
    };

    // Restore saved selection after validation failure
    if (FAKULTAS_SELECT && FAKULTAS_SELECT.value === 'Informatika') {
        onFakultasChange('Informatika');
    }
})();

window.togglePassword = function(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    var eyeOpen = btn.querySelector('.eye-open');
    var eyeClosed = btn.querySelector('.eye-closed');
    if (eyeOpen && eyeClosed) {
        eyeOpen.classList.toggle('hidden', isHidden);
        eyeClosed.classList.toggle('hidden', !isHidden);
    }
};
</script>
@endpush
