@extends('layouts.app')

@section('title', 'Reservasi Ruangan')
@section('header-title', 'Reservasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Reservasi</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola permintaan reservasi ruangan kampus.</p>
        </div>
        @can('create', new \App\Models\Reservation)
        <a href="{{ route('reservations.create') }}" class="uncp-btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajukan Reservasi
        </a>
        @endcan
    </div>

    <div class="uncp-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[rgba(226,232,240,0.85)]">
            <form method="GET" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pemohon / tujuan..." class="uncp-input flex-1">
                <select name="status" class="uncp-select w-full sm:w-40">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Kedaluwarsa</option>
                </select>
                @auth
                @if (auth()->user()->hasRole('admin') && isset($users) && count($users) > 0)
                <select name="user" class="uncp-select w-full sm:w-40">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                    <option value="{{ $u->id }}" {{ request('user') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
                @endif
                @endauth
                <button type="submit" class="uncp-btn-secondary whitespace-nowrap">Filter</button>
                @if (request('search') || request('status'))
                <a href="{{ route('reservations.index') }}" class="uncp-btn-secondary whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        @if ($reservations->isEmpty())
        <div class="uncp-empty">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            Belum ada reservasi.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="uncp-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th class="hidden md:table-cell">Pemohon</th>
                        <th>Ruangan</th>
                        <th class="hidden lg:table-cell">Dosen Pengajar</th>
                        <th class="hidden lg:table-cell">Peserta</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $r)
                    <tr>
                        <td class="font-medium text-[#102B22]">{{ $r->reservation_date?->format('d M Y') }}</td>
                        <td class="text-[#8FA898]">{{ $r->start_time }} – {{ $r->end_time }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ $r->user?->name ?? '-' }}</td>
                        <td class="text-[#8FA898]">{{ $r->room?->name ?? '-' }}</td>
                        <td class="text-[#8FA898] hidden lg:table-cell">
                            @if ($r->lecturer_name)
                            <span class="text-xs font-medium text-[#102B22]">Dosen: {{ $r->lecturer_name }}</span>
                            @else
                            -
                            @endif
                        </td>
                        <td class="text-[#8FA898] hidden lg:table-cell">{{ $r->participant_count }} org</td>
                        <td>
                            @php
                                $badge = match($r->status) {
                                    'pending' => 'uncp-',
                                    'approved' => 'uncp-badge--approved',
                                    'rejected' => 'uncp-badge--rejected',
                                    'cancelled' => 'uncp-badge--cancelled',
                                    'expired' => 'uncp-badge--expired',
                                    default => 'uncp-badge--info',
                                };
                                $label = match($r->status) {
                                    'pending' => 'Pending',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Ditolak',
                                    'cancelled' => 'Dibatalkan',
                                    'expired' => 'Kedaluwarsa',
                                    default => $r->status,
                                };
                            @endphp
                            <span class="uncp-badge {{ $badge }}">{{ $label }}</span>
                        </td>
                        <td class="text-right space-x-2">
                            <a href="{{ route('reservations.show', $r) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                            @can('update', $r)
                            <a href="{{ route('reservations.edit', $r) }}" class="text-[#8FA898] hover:text-[#102B22] text-xs transition-colors">Proses</a>
                            @endcan
                            @can('delete', $r)
                            <form action="{{ route('reservations.destroy', $r) }}" method="POST" class="inline" onsubmit="return confirm('Hapus reservasi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-300 text-xs transition-colors">Hapus</button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-[rgba(226,232,240,0.85)]">
            {{ $reservations->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
