@extends('layouts.app')

@section('title', 'Kalender Ketersediaan')
@section('header-title', 'Kalender')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-bold text-[#102B22]">Kalender Ketersediaan</h2>
        <p class="text-sm text-[#8FA898] mt-0.5">Lihat jadwal dan reservasi ruangan per bulan, minggu, atau hari.</p>
    </div>

    <!-- View switcher & filters -->
    <div class="uncp-card p-4 flex flex-col sm:flex-row gap-3 items-start sm:items-center">
        <div class="flex gap-1 bg-[#FFFFFF] rounded-lg p-1">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'month']) }}"
               class="px-3 py-1.5 text-sm rounded-md transition-colors {{ ($view ?? request('view', 'month')) === 'month' ? 'bg-[#087A43] text-[#102B22] shadow-sm' : 'text-[#8FA898] hover:text-[#102B22]' }}">Bulan</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'week']) }}"
               class="px-3 py-1.5 text-sm rounded-md transition-colors {{ ($view ?? request('view')) === 'week' ? 'bg-[#087A43] text-[#102B22] shadow-sm' : 'text-[#8FA898] hover:text-[#102B22]' }}">Minggu</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'day']) }}"
               class="px-3 py-1.5 text-sm rounded-md transition-colors {{ ($view ?? request('view')) === 'day' ? 'bg-[#087A43] text-[#102B22] shadow-sm' : 'text-[#8FA898] hover:text-[#102B22]' }}">Hari</a>
        </div>

        <form method="GET" class="flex flex-wrap gap-2 items-center">
            @if (request('view') === 'month')
            <input type="month" name="date" value="{{ sprintf('%04d-%02d', $year, $month) }}"
                onchange="this.form.submit()" class="uncp-input !w-auto min-w-[140px]">
            @endif
            <select name="building" class="uncp-select !w-auto" onchange="this.form.submit()">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $b)
                <option value="{{ $b->id }}" {{ request('building') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="view" value="{{ request('view', 'month') }}">
            <input type="hidden" name="year" value="{{ $year ?? now()->year }}">
            <input type="hidden" name="month" value="{{ $month ?? now()->month }}">
        </form>
    </div>

    <!-- Legend -->
    <div class="flex flex-wrap gap-4 text-xs text-[#8FA898] uncp-card px-4 py-3">
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-[#087A43] rounded-sm"></span> Jadwal Kuliah</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-green-500/20 rounded-sm"></span> Reservasi Disetujui</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-yellow-500/20 rounded-sm"></span> Reservasi Pending</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-red-500/20 rounded-sm"></span> Hari Libur</span>
    </div>

    @if (($view ?? request('view')) === 'day')
    @include('calendar.day', ['date' => $date ?? now()->format('Y-m-d'), 'holiday' => $holiday ?? null])
    @elseif(($view ?? request('view')) === 'week')
    @include('calendar.week', ['dates' => $dates ?? [], 'view' => $view ?? 'week'])
    @else
    @include('calendar.month')
    @endif
</div>
@endsection
