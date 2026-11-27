@extends('layouts.app')

@section('title', 'Jadwal Kuliah')
@section('header-title', 'Jadwal')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Jadwal Kuliah</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola jadwal perkuliahan di seluruh ruangan.</p>
        </div>
        @can('create', new \App\Models\Schedule)
        <a href="{{ route('schedules.create') }}" class="uncp-btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Jadwal
        </a>
        @endcan
    </div>

    <div class="uncp-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[rgba(226,232,240,0.85)]">
            <form method="GET" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari mata kuliah / dosen..." class="uncp-input flex-1">
                <select name="room" class="uncp-select w-full sm:w-44">
                    <option value="">Semua Ruangan</option>
                    @foreach ($rooms as $r)
                    <option value="{{ $r->id }}" {{ request('room') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
                <select name="day" class="uncp-select w-full sm:w-40">
                    <option value="">Semua Hari</option>
                    <option value="senin" {{ request('day') === 'senin' ? 'selected' : '' }}>Senin</option>
                    <option value="selasa" {{ request('day') === 'selasa' ? 'selected' : '' }}>Selasa</option>
                    <option value="rabu" {{ request('day') === 'rabu' ? 'selected' : '' }}>Rabu</option>
                    <option value="kamis" {{ request('day') === 'kamis' ? 'selected' : '' }}>Kamis</option>
                    <option value="jumat" {{ request('day') === 'jumat' ? 'selected' : '' }}>Jumat</option>
                    <option value="sabtu" {{ request('day') === 'sabtu' ? 'selected' : '' }}>Sabtu</option>
                </select>
                <select name="filter" class="uncp-select w-full sm:w-40">
                    <option value="">Semua</option>
                    <option value="aktif" {{ request('filter') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('filter') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="uncp-btn-secondary whitespace-nowrap">Filter</button>
                @if (request('search') || request('room') || request('day') || request('filter'))
                <a href="{{ route('schedules.index') }}" class="uncp-btn-secondary whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        @if ($schedules->isEmpty())
        <div class="uncp-empty">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Belum ada jadwal kuliah.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="uncp-table">
                <thead>
                    <tr>
                        <th>Mata Kuliah</th>
                        <th class="hidden md:table-cell">Dosen</th>
                        <th>Ruangan</th>
                        <th>Hari</th>
                        <th class="hidden lg:table-cell">Waktu</th>
                        <th class="hidden lg:table-cell">Periode</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($schedules as $s)
                    <tr>
                        <td class="font-medium text-[#102B22]">{{ $s->subject_name }}</td>
                        <td class="text-[#8FA898] hidden md:table-cell">{{ $s->lecturer_name ?? '-' }}</td>
                        <td class="text-[#8FA898]">{{ $s->room?->name ?? '-' }}</td>
                        <td class="text-[#8FA898] capitalize">{{ $s->day }}</td>
                        <td class="text-[#8FA898] hidden lg:table-cell">{{ $s->start_time }} – {{ $s->end_time }}</td>
                        <td class="text-[#8FA898] hidden lg:table-cell">{{ $s->effective_start_date?->format('d M Y') }} — {{ $s->effective_end_date?->format('d M Y') }}</td>
                        <td>
                            <span class="uncp-badge {{ $s->is_active ? 'uncp-badge--aktif' : 'uncp-badge--nonaktif' }}">
                                {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            <a href="{{ route('schedules.show', $s) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                            @can('update', $s)
                            <a href="{{ route('schedules.edit', $s) }}" class="text-[#8FA898] hover:text-[#102B22] text-xs transition-colors">Edit</a>
                            @endcan
                            @can('delete', $s)
                            <form action="{{ route('schedules.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jadwal {{ $s->subject_name }}?')">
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
            {{ $schedules->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
