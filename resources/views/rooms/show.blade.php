@extends('layouts.app')

@section('title', 'Detail Ruangan')
@section('header-title', 'Detail Ruangan')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('rooms.index') }}" class="uncp-back">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="text-xl font-bold text-[#102B22]">Detail Ruangan</h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-4">
            <div class="uncp-card p-6 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="uncp-badge {{ $room->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                        {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="uncp-badge uncp-badge--info">{{ ucfirst($room->type) }}</span>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Kode</p>
                    <p class="font-mono text-sm font-medium text-[#102B22] mt-1">{{ $room->code }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Nama</p>
                    <p class="text-sm font-medium text-[#102B22] mt-1">{{ $room->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Gedung</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $room->building?->name ?? '-' }} <span class="text-[#8FA898]">({{ $room->building?->code }})</span></p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Kapasitas</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $room->capacity }} orang</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Lantai</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $room->floor }}</p>
                    </div>
                </div>
                @if ($room->description)
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Deskripsi</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $room->description }}</p>
                </div>
                @endif
                @if ($room->photo_url)
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Foto</p>
                    <img src="{{ $room->photo_url }}" alt="foto ruangan" class="mt-2 rounded-md w-full h-40 object-cover border border-[#E0E9E2]">
                </div>
                @endif
            </div>

            <div class="flex gap-2">
                @can('update', $room)
                <a href="{{ route('rooms.edit', $room) }}" class="uncp-btn-secondary flex-1 justify-center">Edit</a>
                @endcan
                @can('delete', $room)
                <form action="{{ route('rooms.destroy', $room) }}" method="POST" class="flex-1" onsubmit="return confirm('Hapus ruangan {{ $room->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="uncp-btn-danger w-full justify-center">Hapus</button>
                </form>
                @endcan
            </div>
        </div>

        <div class="lg:col-span-2">
            <h3 class="font-semibold text-[#102B22] mb-3">Fasilitas ({{ $room->facilities->count() }})</h3>
            @if ($room->facilities->isEmpty())
            <div class="uncp-card p-8 text-center text-sm text-[#8FA898]">Belum ada fasilitas yang terhubung.</div>
            @else
            <div class="uncp-card divide-y divide-[rgba(226,232,240,0.85)]">
                @foreach ($room->facilities as $f)
                <div class="p-4 flex items-start gap-3">
                    <div class="w-8 h-8 bg-[#087A43]/15 rounded-md flex items-center justify-center text-[#087A43] text-sm font-bold flex-shrink-0">{{ strtoupper($f->name[0]) }}</div>
                    <div>
                        <p class="text-sm font-medium text-[#102B22]">{{ $f->name }}</p>
                        @if ($f->category)
                        <p class="text-xs text-[#8FA898]">{{ $f->category }}</p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
