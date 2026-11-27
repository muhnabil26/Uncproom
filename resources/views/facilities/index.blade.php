@extends('layouts.app')

@section('title', 'Manajemen Fasilitas')
@section('header-title', 'Fasilitas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Fasilitas</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola data fasilitas ruangan kampus.</p>
        </div>
        @can('create', new \App\Models\Facility)
        <a href="{{ route('facilities.create') }}" class="uncp-btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Fasilitas
        </a>
        @endcan
    </div>

    <div class="uncp-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[rgba(226,232,240,0.85)]">
            <form method="GET" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari fasilitas..." class="uncp-input flex-1">
                <select name="filter" class="uncp-select w-full sm:w-40">
                    <option value="">Semua</option>
                    <option value="aktif" {{ request('filter') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('filter') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="uncp-btn-secondary whitespace-nowrap">Cari</button>
                @if (request('search') || request('filter'))
                <a href="{{ route('facilities.index') }}" class="uncp-btn-secondary whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        @if ($facilities->isEmpty())
        <div class="uncp-empty">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Belum ada data fasilitas.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="uncp-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th class="hidden md:table-cell">Kategori</th>
                        <th class="hidden lg:table-cell">Ruangan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facilities as $f)
                    <tr>
                        <td class="font-medium text-[#102B22]">{{ $f->name }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ $f->category ?? '-' }}</td>
                        <td class="text-[#8FA898] hidden lg:table-cell">{{ $f->rooms_count }}</td>
                        <td>
                            <span class="uncp-badge {{ $f->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                                {{ $f->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            @can('update', $f)
                            <a href="{{ route('facilities.edit', $f) }}" class="text-[#8FA898] hover:text-[#102B22] text-xs transition-colors">Edit</a>
                            @endcan
                            @can('delete', $f)
                            <form action="{{ route('facilities.destroy', $f) }}" method="POST" class="inline" onsubmit="return confirm('Hapus fasilitas {{ $f->name }}?')">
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
            {{ $facilities->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
