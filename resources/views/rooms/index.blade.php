@extends('layouts.app')

@section('title', 'Manajemen Ruangan')
@section('header-title', 'Ruangan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Ruangan</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola data ruangan kampus.</p>
        </div>
        @can('create', new \App\Models\Room)
        <a href="{{ route('rooms.create') }}" class="uncp-btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Ruangan
        </a>
        @endcan
    </div>

    <div class="uncp-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[rgba(226,232,240,0.85)]">
            <form method="GET" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari ruangan..." class="uncp-input flex-1">
                <select name="building" class="uncp-select w-full sm:w-40">
                    <option value="">Semua Gedung</option>
                    @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" {{ request('building') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
                <select name="type" class="uncp-select w-full sm:w-40">
                    <option value="">Semua Jenis</option>
                    <option value="ruangan" {{ request('type') === 'ruangan' ? 'selected' : '' }}>Ruangan</option>
                    <option value="laboratorium" {{ request('type') === 'laboratorium' ? 'selected' : '' }}>Laboratorium</option>
                </select>
                <button type="submit" class="uncp-btn-secondary whitespace-nowrap">Filter</button>
                @if (request('search') || request('building') || request('type'))
                <a href="{{ route('rooms.index') }}" class="uncp-btn-secondary whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        @if ($rooms->isEmpty())
        <div class="uncp-empty">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
            Belum ada data ruangan.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="uncp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Gedung</th>
                        <th class="hidden md:table-cell">Jenis</th>
                        <th class="hidden md:table-cell">Kapasitas</th>
                        <th class="hidden lg:table-cell">Fasilitas</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                    <tr>
                        <td class="font-mono text-xs text-[#8FA898]">{{ $room->code }}</td>
                        <td class="font-medium text-[#102B22]">{{ $room->name }}</td>
                        <td class="text-[#8FA898]">{{ $room->building?->name ?? '-' }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ ucfirst($room->type) }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ $room->capacity }} org</td>
                        <td class="text-[#8FA898] hidden lg:table-cell">{{ $room->facilities_count }}</td>
                        <td>
                            <span class="uncp-badge {{ $room->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                                {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            <a href="{{ route('rooms.show', $room) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                            @can('update', $room)
                            <a href="{{ route('rooms.edit', $room) }}" class="text-[#8FA898] hover:text-[#102B22] text-xs transition-colors">Edit</a>
                            @endcan
                            @can('delete', $room)
                            <form action="{{ route('rooms.destroy', $room) }}" method="POST" class="inline" onsubmit="return confirm('Hapus ruangan {{ $room->name }}?')">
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
            {{ $rooms->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
