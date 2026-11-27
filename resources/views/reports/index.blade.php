@extends('layouts.app')

@section('title', 'Laporan Reservasi')
@section('header-title', 'Laporan')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-bold text-[#102B22]">Laporan Reservasi</h2>
        <p class="text-sm text-[#8FA898] mt-0.5">Export dan unduh laporan reservasi dalam format PDF atau Excel.</p>
    </div>

    <div class="uncp-card p-6">
        <form method="GET" action="{{ route('reports.pdf') }}" id="filterForm" target="_blank">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="uncp-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="uncp-input">
                </div>
                <div>
                    <label class="uncp-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="uncp-input">
                </div>
                <div>
                    <label class="uncp-label">Status</label>
                    <select name="status" class="uncp-select">
                        <option value="">Semua</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Kedaluwarsa</option>
                    </select>
                </div>
                <div>
                    <label class="uncp-label">Format Export</label>
                    <select name="format" class="uncp-select">
                        <option value="pdf">PDF</option>
                        <option value="xlsx">Excel (.xlsx)</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('reports.index') }}" class="uncp-btn-secondary">Reset</a>
                <button type="submit" class="uncp-btn-primary">Export Laporan</button>
            </div>
        </form>
    </div>

    @if(request('start_date') || request('end_date') || request('status'))
    <div class="uncp-card p-6">
        <h3 class="font-semibold text-[#102B22] mb-4">Ringkasan Periode</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-[#FFFFFF] rounded-lg p-4 text-center border border-[rgba(226,232,240,0.85)]">
                <p class="text-2xl font-bold text-[#087A43]">{{ $stats['total'] ?? 0 }}</p>
                <p class="text-xs text-[#8FA898] mt-1">Total Reservasi</p>
            </div>
            <div class="bg-[#FFFFFF] rounded-lg p-4 text-center border border-[rgba(226,232,240,0.85)]">
                <p class="text-2xl font-bold text-green-400">{{ $stats['approved'] ?? 0 }}</p>
                <p class="text-xs text-[#8FA898] mt-1">Disetujui</p>
            </div>
            <div class="bg-[#FFFFFF] rounded-lg p-4 text-center border border-[rgba(226,232,240,0.85)]">
                <p class="text-2xl font-bold text-yellow-400">{{ $stats['pending'] ?? 0 }}</p>
                <p class="text-xs text-[#8FA898] mt-1">Pending</p>
            </div>
            <div class="bg-[#FFFFFF] rounded-lg p-4 text-center border border-[rgba(226,232,240,0.85)]">
                <p class="text-2xl font-bold text-red-400">{{ $stats['rejected'] ?? 0 }}</p>
                <p class="text-xs text-[#8FA898] mt-1">Ditolak</p>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
