@extends('layouts.app')

@section('title', 'Ajukan Reservasi')
@section('header-title', 'Ajukan Reservasi')

@push('styles')
<style>
    .resumary-card { transition: box-shadow 0.2s ease; }
    .resumary-card:hover { box-shadow: 0 4px 16px rgba(8,122,67,0.10); }
    .resumary-input-wrap { position: relative; }
    .resumary-input-wrap .uncp-input { padding-left: 2.5rem; }
    .resumary-input-icon { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #8FA898; pointer-events: none; transition: color 0.2s; }
    .resumary-input-wrap:focus-within .resumary-input-icon { color: #087A43; }
    .resumary-step-dot { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; transition: all 0.2s; }
    .resumary-step-dot.active { background: #087A43; color: white; box-shadow: 0 2px 8px rgba(8,122,67,0.35); }
    .resumary-step-dot.inactive { background: #E0E9E2; color: #8FA898; }
    @media (prefers-reduced-motion: reduce) {
        .resumary-card, .resumary-btn-submit, .uncp-select, .uncp-input, textarea { transition: none !important; }
    }
</style>
@endpush

@section('content')
<div x-data="reservationForm()" class="space-y-6">

    {{-- Breadcrumb + Header --}}
    <div class="flex flex-col gap-3">
        <nav class="flex items-center gap-2 text-sm text-[#8FA898] flex-wrap" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="hover:text-[#087A43] transition-colors">Dashboard</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('reservations.index') }}" class="hover:text-[#087A43] transition-colors">Reservasi</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-[#102B22] font-semibold">Ajukan Reservasi</span>
        </nav>

        <div class="flex items-start gap-4">
            <div class="flex-1">
                <h1 class="text-xl font-bold text-[#102B22] tracking-tight">Ajukan Reservasi Ruangan</h1>
                <p class="text-sm text-[#8FA898] mt-1">Isi formulir di bawah untuk mengajukan peminjaman ruangan kampus.</p>
            </div>

            {{-- Step indicator --}}
            <div class="hidden sm:flex items-center gap-2 shrink-0">
                <template x-for="(step, i) in ['Pilih Ruangan','Atur Waktu','Detail']" :key="i">
                    <div class="flex items-center gap-2">
                        <div class="resumary-step-dot"
                             :class="(i === 0 && !roomSelected) || (i === 1 && !dateSelected) || (i === 2 && !detailsComplete) ? 'inactive' : 'active'"
                             x-text="i + 1"></div>
                        <span class="text-xs text-[#8FA898] hidden md:inline" x-text="step"></span>
                        <template x-if="i &lt; 2">
                            <svg class="w-3 h-3 text-[#E0E9E2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-6 items-start">

        {{-- ═══════════ FORM COLUMN ═══════════ --}}
        <div class="space-y-5">

            {{-- Error: time / general --}}
            @error('time')
            <div class="border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700 bg-red-50 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>{{ $message }}</div>
            </div>
            @enderror
            @error('general')
            <div class="border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700 bg-red-50 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>{{ $message }}</div>
            </div>
            @enderror

            <form method="POST" action="{{ route('reservations.store') }}" class="space-y-5" id="reservationForm">
                @csrf

                {{-- ── Field: Ruangan ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label for="room_id" class="uncp-label flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                        Ruangan <span class="text-red-400">*</span>
                    </label>
                    <select
                        id="room_id"
                        name="room_id"
                        required
                        x-model="room_id"
                        class="uncp-select @error('room_id') error @enderror"
                        @change="onRoomChange($event)"
                    >
                        <option value="">— Pilih ruangan —</option>
                        @foreach ($rooms as $r)
                        <option value="{{ $r->id }}" {{ old('room_id', $prefillRoomId ?? '') == $r->id ? 'selected' : '' }}>
                            {{ $r->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('room_id')<p class="uncp-error-text">{{ $message }}</p>@enderror

                    {{-- Room details preview --}}
                    <div x-show="selectedRoom" x-transition class="mt-3 p-3 bg-[#F0F7F0] rounded-lg border border-green-100 text-sm">
                        <div class="flex items-center gap-2 mb-1">
                            <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="font-semibold text-[#102B22]" x-text="selectedRoom?.name ?? ''"></span>
                        </div>
                        <div class="space-y-0.5 text-[#64756B]">
                            <template x-if="selectedRoom?.building"><div class="flex gap-2"><span class="w-20 shrink-0">Gedung</span><span x-text="selectedRoom.building"></span></div></template>
                            <template x-if="selectedRoom?.code"><div class="flex gap-2"><span class="w-20 shrink-0">Kode</span><span x-text="selectedRoom.code"></span></div></template>
                            <div class="flex gap-2"><span class="w-20 shrink-0">Tipe</span><span x-text="selectedRoom?.type ?? '-'"></span></div>
                            <div class="flex gap-2"><span class="w-20 shrink-0">Lantai</span><span x-text="(selectedRoom?.floor ?? '-') + ' Lt.'"></span></div>
                            <div class="flex gap-2"><span class="w-20 shrink-0">Kapasitas</span><span x-text="(selectedRoom?.capacity ?? '-') + ' orang'"></span></div>
                        </div>
                    </div>
                </div>

                {{-- ── Field: Tanggal ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label for="reservation_date" class="uncp-label flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Tanggal Reservasi <span class="text-red-400">*</span>
                    </label>
                    <div class="resumary-input-wrap">
                        <input type="date"
                               id="reservation_date"
                               name="reservation_date"
                               value="{{ old('reservation_date', $prefillDate ?? '') }}"
                               :min="today"
                               required
                               x-model="reservation_date"
                               class="uncp-input pl-9 @error('reservation_date') error @enderror"
                               @change="onDateChange()">
                        <svg class="resumary-input-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <p class="text-[11px] text-[#8FA898] mt-1">Tanggal minimal hari ini. Hari libur kampus tidak dapat dipilih.</p>
                    @error('reservation_date')<p class="uncp-error-text">{{ $message }}</p>@enderror

                    {{-- Day badge --}}
                    <div x-show="dayLabel" x-transition class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                         :class="isHoliday ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-green-50 text-[#066536] border border-green-200'"
                         x-text="dayLabel"></div>
                </div>

                {{-- ── Fields: Jam Mulai & Jam Selesai ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label class="uncp-label flex items-center gap-1.5 mb-3">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Waktu Reservasi <span class="text-red-400">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="resumary-input-wrap">
                            <label for="start_time" class="sr-only">Jam Mulai</label>
                            <input type="time"
                                   id="start_time"
                                   name="start_time"
                                   required
                                   :min="startTimeMin"
                                   x-model="start_time"
                                   class="uncp-input pl-9 @error('start_time') error @enderror">
                            <svg class="resumary-input-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3"/></svg>
                            @error('start_time')<p class="uncp-error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="end_time" class="uncp-label flex items-center gap-1.5">
                                Jam Selesai <span class="text-red-400">*</span>
                            </label>
                            <div class="resumary-input-wrap">
                                <input type="time"
                                       id="end_time"
                                       name="end_time"
                                       required
                                       x-model="end_time"
                                       class="uncp-input pl-9 @error('end_time') error @enderror">
                                <svg class="resumary-input-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3"/></svg>
                            </div>
                            @error('end_time')<p class="uncp-error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="text-[11px] text-[#8FA898] mt-2">
                        Durasi: <strong class="text-[#102B22]" x-text="durationText"></strong>
                        <span class="mx-1 text-[#E0E9E2]">•</span>
                        Pengajuan paling lambat <strong class="text-[#102B22]">1 jam</strong> sebelum jam mulai.
                    </p>
                    <p class="text-[11px] text-[#8FA898] mt-1" x-show="reservation_date === today">
                        <template x-if="todayMinStart">
                            <span>Untuk hari ini, jam mulai minimal pukul <strong class="text-[#102B22]" x-text="todayMinStart"></strong> (acuan waktu server <strong class="text-[#102B22]" x-text="cutoffNowMinutes"></strong> Asia/Jakarta).</span>
                        </template>
                        <template x-if="!todayMinStart">
                            <span>Tidak ada jam mulai yang valid untuk hari ini; silakan pilih tanggal berikutnya.</span>
                        </template>
                    </p>
                </div>

                {{-- ── Field: Dosen Pengajar (live) ── --}}
                <div class="uncp-card p-5 resumary-card" x-show="room_id && reservation_date">
                    <div class="flex items-center justify-between gap-2">
                        <label class="uncp-label flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            Dosen Pengajar
                        </label>
                        <span class="text-[11px] text-[#8FA898]" x-show="!lecturersLoading">Jadwal kuliah ruangan di hari terpilih</span>
                    </div>

                    <p x-show="lecturersLoading" class="text-xs text-[#8FA898] mt-2">Memuat jadwal ruangan…</p>

                    <template x-if="!lecturersLoading">
                        <div>
                            <p x-show="roomSchedules.length === 0" class="text-xs text-[#8FA898] mt-2">
                                Tidak ada jadwal kuliah dengan dosen pengajar di ruangan ini pada hari tersebut.
                            </p>
                            <ul x-show="roomSchedules.length > 0" class="mt-2 space-y-1.5">
                                <template x-for="s in roomSchedules" :key="s.start_time + '-' + s.subject">
                                    <li class="flex items-center justify-between gap-2 text-xs bg-[#F0F7F0] border border-green-100 rounded-lg px-3 py-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-[#102B22] truncate">Dosen: <span x-text="s.lecturer"></span></p>
                                            <p class="text-[#8FA898] truncate" x-text="s.subject"></p>
                                        </div>
                                        <span class="text-[#8FA898] whitespace-nowrap" x-text="s.start_time + ' – ' + s.end_time"></span>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="hasTimeConflict" class="mt-2 text-xs text-red-600 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Waktu reservasi bertabrakan dengan jadwal kuliah di ruangan ini.
                            </p>
                        </div>
                    </template>
                </div>

                {{-- ── Field: Nama Dosen yang Mengajar ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label for="lecturer_name" class="uncp-label flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 7.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        Nama Dosen yang Mengajar
                    </label>
                    <div class="resumary-input-wrap">
                        <input type="text"
                               id="lecturer_name"
                               name="lecturer_name"
                               value="{{ old('lecturer_name') }}"
                               maxlength="255"
                               x-model="lecturer_name"
                               class="uncp-input pl-9"
                               placeholder="Contoh: Dr. Budi Santoso, M.T.">
                        <svg class="resumary-input-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 7.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                    <p class="text-[11px] text-[#8FA898] mt-1">Opsional. Isi nama dosen pengampu bila ruangan dipinjam untuk kegiatan perkuliahan.</p>
                    @error('lecturer_name')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>

                {{-- ── Field: Jumlah Peserta ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label for="participant_count" class="uncp-label flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Jumlah Peserta <span class="text-red-400">*</span>
                    </label>
                    <div class="resumary-input-wrap">
                        <input type="number"
                               id="participant_count"
                               name="participant_count"
                               min="1"
                               required
                               x-model.number="participant_count"
                               class="uncp-input pl-9 @error('participant_count') error @enderror"
                               :max="selectedRoom?.capacity ?? 999"
                               @input="checkCapacity()">
                        <svg class="resumary-input-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <p x-show="selectedRoom" class="text-[11px] text-[#8FA898] mt-1">
                        Kapasitas ruangan: <strong class="text-[#102B22]" x-text="selectedRoom?.capacity ?? '?'"></strong> orang
                    </p>
                    <p x-show="capacityWarning" class="uncp-error-text" x-text="capacityWarning"></p>
                    @error('participant_count')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>

                {{-- ── Field: Tujuan ── --}}
                <div class="uncp-card p-5 resumary-card">
                    <label for="purpose" class="uncp-label flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Tujuan <span class="text-red-400">*</span>
                    </label>
                    <textarea
                        id="purpose"
                        name="purpose"
                        rows="4"
                        required
                        x-model="purpose"
                        class="uncp-input @error('purpose') error @enderror resize-none"
                        placeholder="Jelaskan tujuan penggunaan ruangan..."
                    >{{ old('purpose') }}</textarea>
                    <p class="text-[11px] text-[#8FA898] mt-1">Minimal 10 karakter.</p>
                    <p class="text-[11px] text-[#8FA898]">Sisa: <span x-text="Math.max(0, 10 - purpose.length)" class="font-semibold"></span> karakter lagi</p>
                    @error('purpose')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>

                {{-- Buttons --}}
                <div class="flex items-center justify-end gap-3 pt-1">
                    <a href="{{ route('reservations.index') }}" class="uncp-btn-secondary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Batal
                    </a>
                    <button type="submit"
                            class="resumary-btn-submit uncp-btn-primary px-6 py-2.5 text-sm gap-2"
                            :disabled="isSubmitting"
                            x-bind:class="{ 'opacity-50': isSubmitting }">
                        <template x-if="!isSubmitting">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Ajukan Reservasi
                            </span>
                        </template>
                        <template x-if="isSubmitting">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                Mengajukan...
                            </span>
                        </template>
                    </button>
                </div>
            </form>
        </div>

        {{-- ═══════════ SIDEBAR COLUMN ═══════════ --}}
        <div class="space-y-5 sticky top-6">

            {{-- Summary Card --}}
            <div class="uncp-card resumary-card overflow-hidden">
                <div class="px-5 py-3.5 bg-gradient-to-r from-[#087A43] to-[#066536]">
                    <h3 class="text-white font-semibold text-sm flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        Ringkasan Reservasi
                    </h3>
                </div>
                <div class="p-5 space-y-0">
                    <div class="resumary-summary-row">
                        <span class="resumary-summary-label">Ruangan</span>
                        <span class="resumary-summary-value" x-text="summaryRoom ?? 'Belum dipilih'"></span>
                    </div>
                    <div class="resumary-summary-row">
                        <span class="resumary-summary-label">Tanggal</span>
                        <span class="resumary-summary-value" x-text="summaryDate ?? 'Belum dipilih'"></span>
                    </div>
                    <div class="resumary-summary-row">
                        <span class="resumary-summary-label">Waktu</span>
                        <span class="resumary-summary-value" x-text="summaryTime ?? 'Belum dipilih'"></span>
                    </div>
                    <div class="resumary-summary-row">
                        <span class="resumary-summary-label">Durasi</span>
                        <span class="resumary-summary-value" x-text="summaryDuration ?? '-'"></span>
                    </div>
                    <div class="resumary-summary-row" x-show="roomLecturers.length > 0">
                        <span class="resumary-summary-label">Jadwal Ruangan</span>
                        <span class="resumary-summary-value" x-text="roomLecturers.join(', ')"></span>
                    </div>
                    <div class="resumary-summary-row" x-show="summaryLecturer">
                        <span class="resumary-summary-label">Dosen Pengajar</span>
                        <span class="resumary-summary-value" x-text="summaryLecturer"></span>
                    </div>
                    <div class="resumary-summary-row">
                        <span class="resumary-summary-label">Peserta</span>
                        <span class="resumary-summary-value" x-text="summaryParticipants ?? '-'"></span>
                    </div>
                    <div class="resumary-summary-row" x-show="!!summaryPurpose">
                        <span class="resumary-summary-label">Tujuan</span>
                        <span class="resumary-summary-value" x-text="summaryPurpose.slice(0, 40) + (summaryPurpose.length > 40 ? '...' : '')"></span>
                    </div>
                </div>
            </div>

            {{-- Guidelines Card --}}
            <div class="uncp-card resumary-card overflow-hidden">
                <div class="px-5 py-3 border-b border-[#E0E9E2]">
                    <h3 class="font-semibold text-sm text-[#102B22] flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Panduan Pengajuan
                    </h3>
                </div>
                <div class="p-5 space-y-3 text-sm text-[#64756B]">
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#087A43]/10 text-[#087A43] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <p>Pilih ruangan yang tersedia sesuai kebutuhan.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#087A43]/10 text-[#087A43] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <p>Tentukan tanggal dan waktu reservasi. Pastikan tidak bertabrakan dengan jadwal lain.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#087A43]/10 text-[#087A43] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <p>Masukkan jumlah peserta sesuai kapasitas ruangan yang dipilih.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#087A43]/10 text-[#087A43] text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <p>Jelaskan tujuan penggunaan ruangan secara jelas.</p>
                    </div>
                </div>
            </div>

            {{-- Rules Card --}}
            <div class="uncp-card resumary-card overflow-hidden">
                <div class="px-5 py-3 border-b border-[#E0E9E2]">
                    <h3 class="font-semibold text-sm text-[#102B22] flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#EABF26]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Ketentuan Peminjaman
                    </h3>
                </div>
                <div class="p-5 space-y-2.5 text-sm text-[#64756B]">
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-[#EABF26] shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        <p>Pengajuan paling lambat <strong class="text-[#102B22]">1 jam</strong> sebelum jam mulai reservasi.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-red-400 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        <p>Tidak dapat melakukan reservasi pada <strong class="text-[#102B22]">hari libur kampus</strong>.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-red-400 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        <p>Jumlah peserta <strong class="text-[#102B22]">tidak boleh melebihi</strong> kapasitas ruangan.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-[#087A43] shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <p>Pengajuan akan dicek oleh admin kampus sebelum disetujui.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-[#087A43] shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <p>Reservasi bersifat <strong class="text-[#102B22]">pending</strong> hingga disetujui.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function reservationForm() {
    return {
        rooms: @json($roomOptions),
        room_id: @json(old('room_id', $prefillRoomId ?? '')),
        reservation_date: @json(old('reservation_date', $prefillDate ?? '')),
        start_time: @json(old('start_time', '')),
        end_time: @json(old('end_time', '')),
        participant_count: @json(old('participant_count', '')),
        purpose: @json(old('purpose', '')),
        lecturer_name: @json(old('lecturer_name', '')),
        today: '{{ date('Y-m-d') }}',
        todayMinStart: @json($todayMinStart ?? null),
        cutoffNowMinutes: @json($cutoffNowMinutes ?? '-'),
        selectedRoom: null,
        isHoliday: false,
        dayLabel: '',
        capacityWarning: '',
        isSubmitting: false,
        roomLecturersUrl: "{{ route('reservations.room-lecturers') }}",
        roomLecturers: [],
        roomSchedules: [],
        lecturersLoading: false,

        init() {
            if (this.room_id) this.onRoomChange({ target: { value: this.room_id } });
            if (this.reservation_date) this.onDateChange();
            this.$watch('room_id', v => { if(v) this.onRoomChange({target:{value:v}}); else { this.selectedRoom = null; this.fetchRoomLecturers(); } });
            this.$watch('reservation_date', () => this.onDateChange());
            this.$watch('start_time', () => this.syncSummary());
            this.$watch('end_time', () => this.syncSummary());
            this.$watch('participant_count', () => this.syncSummary());
            this.$watch('purpose', () => this.syncSummary());

            const form = document.getElementById('reservationForm');
            if (form) {
                form.addEventListener('submit', () => { this.isSubmitting = true; });
            }
        },

        get durationText() {
            if (!this.start_time || !this.end_time) return '-';
            const [sh, sm] = this.start_time.split(':').map(Number);
            const [eh, em] = this.end_time.split(':').map(Number);
            const diff = (eh * 60 + em) - (sh * 60 + sm);
            if (diff <= 0) return '-';
            const h = Math.floor(diff / 60);
            const m = diff % 60;
            if (h > 0 && m > 0) return `${h} jam ${m} menit`;
            if (h > 0) return `${h} jam`;
            return `${m} menit`;
        },

        get summaryRoom() {
            if (!this.selectedRoom) return 'Belum dipilih';
            return this.selectedRoom.name;
        },

        get summaryDate() {
            if (!this.reservation_date) return 'Belum dipilih';
            const d = new Date(this.reservation_date + 'T00:00:00');
            return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        get summaryTime() {
            if (!this.start_time || !this.end_time) return 'Belum dipilih';
            return `${this.start_time} - ${this.end_time}`;
        },

        get summaryDuration() {
            if (!this.start_time || !this.end_time) return '-';
            return this.durationText;
        },

        get summaryParticipants() {
            if (!this.participant_count) return '-';
            return `${this.participant_count} orang`;
        },

        get summaryPurpose() {
            return this.purpose || '';
        },

        get summaryLecturer() {
            return this.lecturer_name.trim() || '';
        },

        get roomSelected() { return !!this.room_id; },
        get dateSelected() { return !!this.reservation_date; },
        get detailsComplete() { return !!this.purpose && this.purpose.length >= 10; },

        get startTimeMin() {
            return this.reservation_date === this.today ? this.todayMinStart : null;
        },

        get hasTimeConflict() {
            if (!this.start_time || !this.end_time || this.roomSchedules.length === 0) return false;
            return this.roomSchedules.some(s => this.start_time < s.end_time && this.end_time > s.start_time);
        },

        async fetchRoomLecturers() {
            if (!this.room_id || !this.reservation_date) {
                this.roomLecturers = [];
                this.roomSchedules = [];
                return;
            }
            this.lecturersLoading = true;
            const url = `${this.roomLecturersUrl}?room_id=${encodeURIComponent(this.room_id)}&date=${encodeURIComponent(this.reservation_date)}`;
            try {
                const res = await fetch(url);
                if (!res.ok) return;
                const data = await res.json();
                this.roomSchedules = data.schedules || [];
                this.roomLecturers = data.lecturers || [];
            } finally {
                this.lecturersLoading = false;
            }
        },

        onRoomChange(e) {
            const rid = parseInt(e.target.value);
            if (!rid) { this.selectedRoom = null; this.capacityWarning = ''; this.fetchRoomLecturers(); return; }
            this.selectedRoom = this.rooms.find(r => r.id === rid) || null;
            this.capacityWarning = '';
            this.fetchRoomLecturers();
            this.syncSummary();
        },

        onDateChange() {
            if (!this.reservation_date) { this.dayLabel = ''; this.isHoliday = false; this.fetchRoomLecturers(); return; }
            const d = new Date(this.reservation_date + 'T00:00:00');
            const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
            const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            this.dayLabel = `${days[d.getDay()]}, ${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
            this.isHoliday = false;
            this.fetchRoomLecturers();
            this.syncSummary();
        },

        checkCapacity() {
            if (!this.selectedRoom) { this.capacityWarning = ''; return; }
            const count = parseInt(this.participant_count) || 0;
            if (count > this.selectedRoom.capacity) {
                this.capacityWarning = `Jumlah peserta melebihi kapasitas (${this.selectedRoom.capacity} orang).`;
            } else {
                this.capacityWarning = '';
            }
        },

        syncSummary() {}
    };
}
</script>
@endpush
