@extends('layouts.dashboard-dosen')

@section('title', 'Persetujuan Ruangan')
@section('header-title', 'Persetujuan Ruangan')

@section('content')
<div class="space-y-6 uncp-page-enter--dosen">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Persetujuan Ruangan</h2>
            <p class="text-sm text-[#64756B] mt-0.5">
                Daftar reservasi ruangan yang telah disetujui Admin. Gunakan pencarian nama dosen untuk menemukan jadwal penggunaan ruangan.
            </p>
        </div>
        <div class="shrink-0">
            <span class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-[#E8F5ED] border border-[#C9E6D5] text-[#066536] text-xs font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ number_format($reservations->total()) }} reservasi disetujui
            </span>
        </div>
    </div>

    {{-- FILTER / SEARCH --}}
    <div class="bg-white border border-[#E0E9E2] rounded-xl overflow-hidden shadow-sm">
        <form method="GET" action="{{ route('dosen.room-approvals.index') }}" class="uncp-filter-bar" role="search">
            <div class="uncp-filter-field">
                <svg class="uncp-filter-field__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <label for="search" class="sr-only">Cari nama dosen</label>
                <input type="text" name="search" id="search" value="{{ $search }}"
                       placeholder="Cari nama dosen..." class="uncp-input">
            </div>

            <label for="date" class="sr-only">Tanggal penggunaan</label>
            <input type="date" name="date" id="date" value="{{ $date }}" class="uncp-input">

            <label for="building" class="sr-only">Filter gedung</label>
            <select name="building" id="building" class="uncp-select">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $building)
                <option value="{{ $building->id }}" {{ (string) $buildingId === (string) $building->id ? 'selected' : '' }}>
                    {{ $building->name }}
                </option>
                @endforeach
            </select>

            <button type="submit"
                    class="px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-semibold rounded-lg transition-colors shadow-sm">
                Cari
            </button>

            @if ($search !== '' || $date || $buildingId)
            <a href="{{ route('dosen.room-approvals.index') }}" class="uncp-filter-reset">Reset</a>
            @endif
        </form>

        {{-- HASIL --}}
        @if ($reservations->isEmpty())
        <div class="uncp-empty--dosen">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            @if ($search !== '' || $date || $buildingId)
                <p>Tidak ada reservasi disetujui yang cocok dengan pencarian atau filter Anda.</p>
            @else
                <p>Belum ada reservasi ruangan yang disetujui Admin.</p>
            @endif
        </div>
        @else

        {{-- Mobile: daftar berbentuk card --}}
        <div class="md:hidden divide-y divide-[#EDF3EE]">
            @foreach ($reservations as $reservation)
            <article class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 shrink-0 rounded-full bg-[#D1F2DB] text-[#066536] text-xs font-bold flex items-center justify-center">
                            {{ strtoupper(substr($reservation->user?->name ?? 'D', 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#102B22] text-sm truncate">{{ $reservation->user?->name ?? '-' }}</p>
                            <p class="text-[11px] text-[#8FA898] truncate">{{ $reservation->purpose }}</p>
                        </div>
                    </div>
                    <span class="uncp-badge uncp-badge--approved shrink-0">Disetujui</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-[#8FA898] font-semibold">Ruangan</p>
                        <p class="text-xs font-medium text-[#102B22]">{{ $reservation->room?->name ?? '-' }}</p>
                        <p class="text-[10px] text-[#8FA898]">{{ $reservation->room?->building?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-[#8FA898] font-semibold">Tanggal</p>
                        <p class="text-xs font-medium text-[#102B22]">{{ $reservation->reservation_date?->format('d M Y') }}</p>
                        <p class="text-[10px] text-[#8FA898]">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</p>
                    </div>
                </div>

                <a href="{{ route('dosen.room-approvals.show', $reservation) }}"
                   class="flex items-center justify-center gap-1.5 w-full py-2 text-xs font-medium text-[#087A43] hover:text-[#066536] border border-[#C9E6D5] rounded-lg hover:bg-[#E8F5ED] transition-colors">
                    Lihat Detail
                </a>
            </article>
            @endforeach
        </div>

        {{-- Desktop: tabel --}}
        <div class="overflow-x-auto hidden md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] bg-[#F8FAF9] text-xs font-semibold text-[#64756B] uppercase tracking-wide">
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Ruangan</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Gedung</th>
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5 hidden lg:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5 hidden xl:table-cell">Tujuan</th>
                        <th class="text-left py-3 px-5">Status</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDF3EE]">
                    @foreach ($reservations as $reservation)
                    <tr class="hover:bg-[#F8FAF9] transition-colors">
                        <td class="py-3 px-5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 shrink-0 rounded-full bg-[#D1F2DB] text-[#066536] text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($reservation->user?->name ?? 'D', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium text-[#102B22] truncate text-xs">{{ $reservation->user?->name ?? '-' }}</p>
                                    <p class="text-[10px] text-[#8FA898] truncate md:hidden">{{ $reservation->room?->building?->name ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-5">
                            <span class="font-medium text-[#102B22] text-xs">{{ $reservation->room?->name ?? '-' }}</span>
                            @if ($reservation->room?->code)
                            <span class="block text-[10px] text-[#8FA898] font-mono">{{ $reservation->room->code }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-5 text-[#64756B] text-xs hidden md:table-cell">{{ $reservation->room?->building?->name ?? '-' }}</td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <span class="font-medium text-[#102B22] text-xs">{{ $reservation->reservation_date?->format('d M Y') }}</span>
                            <span class="block text-[10px] text-[#8FA898] lg:hidden">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</span>
                        </td>
                        <td class="py-3 px-5 text-[#64756B] whitespace-nowrap hidden lg:table-cell text-xs">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</td>
                        <td class="py-3 px-5 text-[#64756B] hidden xl:table-cell max-w-[200px]">
                            <span class="block truncate text-xs" title="{{ $reservation->purpose }}">{{ $reservation->purpose }}</span>
                        </td>
                        <td class="py-3 px-5">
                            <span class="uncp-badge uncp-badge--approved">Disetujui</span>
                        </td>
                        <td class="py-3 px-5 text-right">
                            <a href="{{ route('dosen.room-approvals.show', $reservation) }}"
                               class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors whitespace-nowrap">Detail</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($reservations->hasPages())
        <div class="px-5 py-4 border-t border-[#E0E9E2] bg-[#F8FAF9]">
            {{ $reservations->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
