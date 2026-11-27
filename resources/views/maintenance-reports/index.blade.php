@extends('layouts.dashboard')

@section('title', 'Pemeliharaan â€” Daftar Laporan')
@section('header-title', 'Laporan Pemeliharaan')

@section('content')
<div class="space-y-6 uncp-page-enter">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Laporan Pemeliharaan</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola dan pantau laporan kerusakan fasilitas ruangan.</p>
        </div>
        @can('create', \App\Models\MaintenanceReport::class)
        <a href="{{ route('maintenance-reports.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-md shadow-[#087A43]/20">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Laporan
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <form method="GET" class="uncp-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor, judul, ruanganâ€¦"
               class="px-3 py-2 border border-[#E0E9E2] rounded-lg text-sm bg-white placeholder:text-[#8FA898] focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">

        <select name="status" class="px-3 py-2 border border-[#E0E9E2] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
            <option value="">Semua Status</option>
            <option value="pending_verification" {{ request('status')==='pending_verification'?'selected':'' }}>Menunggu Verifikasi</option>
            <option value="verified" {{ request('status')==='verified'?'selected':'' }}>Terverifikasi</option>
            <option value="being_inspected" {{ request('status')==='being_inspected'?'selected':'' }}>Sedang Diperiksa</option>
            <option value="awaiting_repair" {{ request('status')==='awaiting_repair'?'selected':'' }}>Menunggu Perbaikan</option>
            <option value="being_repaired" {{ request('status')==='being_repaired'?'selected':'' }}>Sedang Diperbaiki</option>
            <option value="completed" {{ request('status')==='completed'?'selected':'' }}>Selesai</option>
            <option value="rejected" {{ request('status')==='rejected'?'selected':'' }}>Ditolak</option>
        </select>

        <select name="priority" class="px-3 py-2 border border-[#E0E9E2] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
            <option value="">Semua Prioritas</option>
            <option value="high" {{ request('priority')==='high'?'selected':'' }}>Tinggi</option>
            <option value="medium" {{ request('priority')==='medium'?'selected':'' }}>Sedang</option>
            <option value="low" {{ request('priority')==='low'?'selected':'' }}>Rendah</option>
        </select>

        <select name="category_id" class="px-3 py-2 border border-[#E0E9E2] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
            <option value="{{ $cat->id }}" {{ request('category_id')===$cat->id?'selected':'' }}>{{ $cat->name }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-3 py-2 bg-[#16A34A] hover:bg-[#059669] text-white text-sm rounded-lg transition-colors">Filter</button>
            <a href="{{ route('maintenance-reports.index') }}" class="px-3 py-2 bg-white border border-[#E0E9E2] text-[#64756B] text-sm rounded-lg hover:bg-[#FFFFFF] transition-colors text-center">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="uncp-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898] uppercase tracking-wider">
                        <th class="text-left py-3 px-4">Nomor</th>
                        <th class="text-left py-3 px-4">Judul</th>
                        <th class="text-left py-3 px-4 hidden md:table-cell">Ruangan</th>
                        <th class="text-left py-3 px-4 hidden lg:table-cell">Kategori</th>
                        <th class="text-center py-3 px-4">Prioritas</th>
                        <th class="text-center py-3 px-4">Status</th>
                        <th class="text-left py-3 px-4 hidden md:table-cell">Petugas</th>
                        <th class="text-right py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.7)]">
                    @forelse($reports as $report)
                    <tr class="hover:bg-[#FFFFFF]/[50] transition-colors">
                        <td class="py-3 px-4 font-mono text-xs text-[#087A43]">{{ $report->report_number }}</td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-[#102B22]">{{ Str::limit($report->title, 40) }}</div>
                            <div class="text-xs text-[#8FA898]">{{ $report->reporter?->name ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4 text-[#64756B] hidden md:table-cell">{{ $report->room?->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-[#8FA898] text-xs hidden lg:table-cell">{{ $report->category?->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-center">
                            @php $pColor = match($report->priority){'high'=>'bg-red-500/15 text-red-500','medium'=>'bg-yellow-500/15 text-yellow-600','low'=>'bg-green-500/15 text-green-600'}; @endphp
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $pColor }}">{{ $report->priorityLabel() }}</span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @php
                                $sColor = match($report->status){
                                    'pending_verification'=>'bg-yellow-500/15 text-yellow-600',
                                    'verified'=>'bg-blue-500/15 text-blue-600',
                                    'being_inspected'=>'bg-purple-500/15 text-purple-600',
                                    'awaiting_repair'=>'bg-orange-500/15 text-orange-600',
                                    'being_repaired'=>'bg-cyan-500/15 text-cyan-600',
                                    'completed'=>'bg-green-500/15 text-green-600',
                                    'rejected'=>'bg-red-500/15 text-red-500',
                                };
                            @endphp
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $sColor }}">{{ $report->statusLabel() }}</span>
                        </td>
                        <td class="py-3 px-4 text-xs text-[#8FA898] hidden md:table-cell">
                            {{ $report->assignedUser?->name ?? '<span class="italic">-</span>' }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('maintenance-reports.show', $report) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 bg-[#087A43]/10 hover:bg-[#087A43]/20 text-[#066536] text-xs font-medium rounded-lg transition-colors">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-[#8FA898]">
                            <svg class="w-10 h-10 mx-auto mb-2 text-[#64756B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <p class="text-sm">Belum ada laporan pemeliharaan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $reports->links() }}
</div>
@endsection
