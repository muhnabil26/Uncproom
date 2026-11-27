@extends('layouts.app')

@section('title', 'Detail Gedung')
@section('header-title', 'Detail Gedung')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('buildings.index') }}" class="uncp-back">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="text-xl font-bold text-[#102B22]">Detail Gedung</h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-4">
            <div class="uncp-card p-6 space-y-3">
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Kode</p>
                    <p class="font-mono text-sm font-medium text-[#102B22] mt-1">{{ $building->code }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Nama</p>
                    <p class="text-sm font-medium text-[#102B22] mt-1">{{ $building->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Lokasi</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $building->location ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Status</p>
                    <p class="mt-1"><span class="uncp-badge {{ $building->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">{{ $building->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
                </div>
                @if ($building->description)
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Deskripsi</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $building->description }}</p>
                </div>
                @endif
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Total Ruangan</p>
                    <p class="text-2xl font-bold text-[#102B22] mt-1">{{ $building->rooms_count }}</p>
                </div>
            </div>

            <div class="flex gap-2">
                @can('update', $building)
                <a href="{{ route('buildings.edit', $building) }}" class="uncp-btn-secondary flex-1 justify-center">Edit</a>
                @endcan
                @can('delete', $building)
                <form action="{{ route('buildings.destroy', $building) }}" method="POST" class="flex-1" onsubmit="return confirm('Hapus gedung {{ $building->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="uncp-btn-danger w-full justify-center">Hapus</button>
                </form>
                @endcan
            </div>
        </div>

        <div class="lg:col-span-2">
            <h3 class="font-semibold text-[#102B22] mb-3">Daftar Ruangan</h3>
            @if ($building->rooms->isEmpty())
            <div class="uncp-card p-8 text-center text-sm text-[#8FA898]">Belum ada ruangan di gedung ini.</div>
            @else
            <div class="uncp-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="uncp-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th class="hidden sm:table-cell">Jenis</th>
                                <th>Kapasitas</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($building->rooms as $room)
                            <tr>
                                <td class="font-mono text-xs text-[#8FA898]">{{ $room->code }}</td>
                                <td class="font-medium text-[#102B22]">{{ $room->name }}</td>
                                <td class="text-[#8FA898] hidden sm:table-cell">{{ ucfirst($room->type) }}</td>
                                <td class="text-[#8FA898]">{{ $room->capacity }} orang</td>
                                <td>
                                    <span class="uncp-badge {{ $room->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                                        {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
