@extends('layouts.dashboard')

@section('title', 'Master Mahasiswa')
@section('header-title', 'Master Mahasiswa')

@section('content')
<div class="space-y-6 uncp-page-enter">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Master Mahasiswa</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Data induk NIM untuk validasi registrasi mahasiswa UNCP Room.</p>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="uncp-card p-5">
            <p class="text-xs uppercase tracking-wider text-[#8FA898]">Total NIM</p>
            <p class="text-2xl font-bold text-[#102B22] mt-1">{{ number_format($total) }}</p>
        </div>
        <div class="uncp-card p-5">
            <p class="text-xs uppercase tracking-wider text-[#8FA898]">Belum Diverifikasi</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($belumDiverifikasi) }}</p>
        </div>
        <div class="uncp-card p-5">
            <p class="text-xs uppercase tracking-wider text-[#8FA898]">Aktif</p>
            <p class="text-2xl font-bold text-[#16A34A] mt-1">{{ number_format($aktif) }}</p>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session('success'))
    <div class="bg-green-50 border border-green-200 rounded-xl px-5 py-4">
        <p class="text-sm text-green-700">{{ session('success') }}</p>
    </div>
    @endif

    @if (session('error'))
    <div class="bg-red-50 border border-red-200 rounded-xl px-5 py-4">
        <p class="text-sm text-red-700">{{ session('error') }}</p>
    </div>
    @endif

    @if (session('import_result'))
    @php $importResult = session('import_result'); @endphp
    <div class="bg-blue-50 border border-blue-200 rounded-xl px-5 py-4 space-y-2">
        <p class="text-sm font-semibold text-blue-800">Hasil import CSV</p>
        <ul class="text-sm text-blue-700 space-y-0.5">
            <li>NIM baru ditambahkan: <strong>{{ number_format($importResult['inserted']) }}</strong></li>
            <li>NIM diperbarui: <strong>{{ number_format($importResult['updated']) }}</strong></li>
            <li>Baris dilewati: <strong>{{ number_format($importResult['skipped']) }}</strong></li>
        </ul>
        @if (! empty($importResult['errors']))
        <div class="mt-2">
            <p class="text-xs font-semibold text-amber-800">Catatan baris bermasalah:</p>
            <ul class="text-xs text-amber-700 list-disc list-inside max-h-40 overflow-y-auto">
                @foreach (array_slice($importResult['errors'], 0, 20) as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            @if (count($importResult['errors']) > 20)
            <p class="text-xs text-amber-700 mt-1">… dan {{ count($importResult['errors']) - 20 }} catatan lain.</p>
            @endif
        </div>
        @endif
    </div>
    @endif

    {{-- Import CSV --}}
    <div class="uncp-card p-6">
        <h3 class="text-base font-semibold text-[#102B22] mb-1">Import Data Resmi Akademik (CSV)</h3>
        <p class="text-sm text-[#8FA898] mb-4">
            Format kolom: <code class="font-mono text-xs">nim, nama, program_studi, status_mahasiswa</code>.
            NIM wajib 10 digit. NIM yang sudah ada akan diperbarui, bukan diduplikasi.
        </p>
        <form method="POST" action="{{ route('admin.master-mahasiswa.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="file" class="block text-sm font-medium text-[#102B22] mb-1">Berkas CSV</label>
                <input type="file" name="file" id="file" accept=".csv,text/csv" required
                       class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                @error('file')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="uncp-btn-primary whitespace-nowrap">Import CSV</button>
        </form>
    </div>

    {{-- Filter --}}
    <div class="uncp-card p-6">
        <form method="GET" action="{{ route('admin.master-mahasiswa.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1">
                <label for="search" class="block text-sm font-medium text-[#102B22] mb-1">Cari NIM</label>
                <input type="text" name="search" id="search" value="{{ $search }}" placeholder="Masukkan NIM 10 digit"
                       class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
            </div>
            <div class="sm:w-56">
                <label for="status" class="block text-sm font-medium text-[#102B22] mb-1">Status</label>
                <select name="status" id="status"
                        class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                    <option value="">Semua status</option>
                    <option value="belum_diverifikasi" @selected($status === 'belum_diverifikasi')>Belum Diverifikasi</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="tidak_aktif" @selected($status === 'tidak_aktif')>Tidak Aktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.master-mahasiswa.index') }}" class="uncp-btn-secondary">Reset</a>
                <button type="submit" class="uncp-btn-primary">Cari</button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="uncp-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898] uppercase tracking-wider">
                        <th class="text-left py-3 px-4">NIM</th>
                        <th class="text-left py-3 px-4 hidden md:table-cell">Nama</th>
                        <th class="text-left py-3 px-4 hidden lg:table-cell">Program Studi</th>
                        <th class="text-left py-3 px-4">Status</th>
                        <th class="text-right py-3 px-4">Ubah Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.7)]">
                    @forelse ($mahasiswa as $row)
                    <tr class="hover:bg-[#FFFFFF]/[50] transition-colors">
                        <td class="py-3 px-4 font-mono text-xs text-[#102B22]">{{ $row->nim }}</td>
                        <td class="py-3 px-4 text-[#64756B] hidden md:table-cell">{{ $row->nama ?? '—' }}</td>
                        <td class="py-3 px-4 text-[#64756B] hidden lg:table-cell">{{ $row->program_studi ?? '—' }}</td>
                        <td class="py-3 px-4">
                            @php
                                $badge = match ($row->status_mahasiswa) {
                                    'aktif' => 'bg-green-500/15 text-green-700',
                                    'tidak_aktif' => 'bg-red-500/15 text-red-600',
                                    default => 'bg-amber-500/15 text-amber-700',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">
                                {{ $row->statusLabel() }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <form method="POST" action="{{ route('admin.master-mahasiswa.update-status', $row) }}" class="inline-flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <select name="status_mahasiswa" aria-label="Status NIM {{ $row->nim }}"
                                        class="px-2 py-1.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40">
                                    <option value="belum_diverifikasi" @selected($row->status_mahasiswa === 'belum_diverifikasi')>Belum Diverifikasi</option>
                                    <option value="aktif" @selected($row->status_mahasiswa === 'aktif')>Aktif</option>
                                    <option value="tidak_aktif" @selected($row->status_mahasiswa === 'tidak_aktif')>Tidak Aktif</option>
                                </select>
                                <button type="submit" class="px-2.5 py-1 bg-[#087A43]/10 hover:bg-[#087A43]/20 text-[#066536] text-xs font-medium rounded-lg transition-colors">Simpan</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-12 text-center text-[#8FA898] text-sm">Belum ada data NIM pada master mahasiswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $mahasiswa->links() }}
</div>
@endsection
