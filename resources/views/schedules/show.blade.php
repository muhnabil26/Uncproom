@extends('layouts.app')

@section('title', 'Detail Jadwal')
@section('header-title', 'Detail Jadwal')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('schedules.index') }}" class="uncp-back">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="text-xl font-bold text-[#102B22]">Detail Jadwal</h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-4">
            <div class="uncp-card p-6 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="uncp-badge {{ $schedule->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                        {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Mata Kuliah</p>
                    <p class="font-medium text-[#102B22] mt-1">{{ $schedule->subject_name }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Dosen</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->lecturer_name ?? $schedule->lecturer?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Ruangan</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->room?->name ?? '-' }} ({{ $schedule->room?->code ?? '' }})</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Hari</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1 capitalize">{{ $schedule->day }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Waktu</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $schedule->start_time }} — {{ $schedule->end_time }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Mulai Efektif</p>
                        <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->effective_start_date?->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Sampai Efektif</p>
                        <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->effective_end_date?->format('d M Y') }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Semester</p>
                        <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->semester }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Tahun Ajaran</p>
                        <p class="text-sm text-[#8FA898] mt-1">{{ $schedule->academic_year }}</p>
                    </div>
                </div>
            </div>

            <div class="flex gap-2">
                @can('update', $schedule)
                <a href="{{ route('schedules.edit', $schedule) }}" class="uncp-btn-secondary flex-1 justify-center">Edit</a>
                @endcan
                @can('delete', $schedule)
                <form action="{{ route('schedules.destroy', $schedule) }}" method="POST" class="flex-1" onsubmit="return confirm('Hapus jadwal {{ $schedule->subject_name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="uncp-btn-danger w-full justify-center">Hapus</button>
                </form>
                @endcan
            </div>
        </div>

        <div class="lg:col-span-2">
            <h3 class="font-semibold text-[#102B22] mb-3">Ringkasan</h3>
            <div class="uncp-card p-6 text-sm text-[#8FA898] space-y-2">
                <p>Jadwal ini berlangsung setiap <strong class="text-[#102B22]">{{ $schedule->day }}</strong> pukul <strong class="text-[#102B22]">{{ $schedule->start_time }}–{{ $schedule->end_time }}</strong>.</p>
                <p>Berlaku efektif dari <strong class="text-[#102B22]">{{ $schedule->effective_start_date?->format('d M Y') }}</strong> hingga <strong class="text-[#102B22]">{{ $schedule->effective_end_date?->format('d M Y') }}</strong>.</p>
                <p>Semester: <strong class="text-[#102B22]">{{ $schedule->semester }}</strong} · Tahun Ajaran: <strong class="text-[#102B22]">{{ $schedule->academic_year }}</strong></p>
            </div>
        </div>
    </div>
</div>
@endsection
