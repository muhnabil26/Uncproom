@extends('layouts.app')

@section('title', 'Manajemen Gedung')
@section('header-title', 'Gedung')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Gedung</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola data gedung kampus.</p>
        </div>
        @can('create', new \App\Models\Building)
        <a href="{{ route('buildings.create') }}" class="uncp-btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Gedung
        </a>
        @endcan
    </div>

    <div class="uncp-card overflow-hidden">
        {{-- Search bar --}}
        <div class="px-5 py-4 border-b border-[rgba(226,232,240,0.85)]">
            <form method="GET" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari gedung..." class="uncp-input flex-1">
                <select name="filter" class="uncp-select w-full sm:w-40">
                    <option value="">Semua</option>
                    <option value="aktif" {{ request('filter') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('filter') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="uncp-btn-secondary whitespace-nowrap">Cari</button>
                @if (request('search') || request('filter'))
                <a href="{{ route('buildings.index') }}" class="uncp-btn-secondary whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        @if ($buildings->isEmpty())
        <div class="uncp-empty">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Belum ada data gedung.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="uncp-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th class="hidden md:table-cell">Lokasi</th>
                        <th>Ruangan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($buildings as $b)
                    <tr>
                        <td class="font-mono text-xs text-[#8FA898]">{{ $b->code }}</td>
                        <td class="font-medium text-[#102B22]">{{ $b->name }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ $b->location ?? '-' }}</td>
                        <td class="text-[#8FA898]">{{ $b->rooms_count }}</td>
                        <td>
                            <span class="uncp-badge {{ $b->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                                {{ $b->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            <a href="{{ route('buildings.show', $b) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                            @can('update', $b)
                            <a href="{{ route('buildings.edit', $b) }}" class="text-[#8FA898] hover:text-[#102B22] text-xs transition-colors">Edit</a>
                            @endcan
                            @can('delete', $b)
                            <form action="{{ route('buildings.destroy', $b) }}" method="POST" class="inline" onsubmit="return confirm('Hapus gedung {{ $b->name }}?')">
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
            {{ $buildings->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
