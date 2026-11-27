@extends('layouts.dashboard')

@section('title', 'Kategori Pemeliharaan')
@section('header-title', 'Kategori Kerusakan')

@section('content')
<div class="space-y-6 uncp-page-enter">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Kategori Kerusakan</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola kategori laporan kerusakan fasilitas.</p>
        </div>
        <a href="{{ route('maintenance-categories.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-md shadow-[#087A43]/20">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Kategori
        </a>
    </div>

    <div class="uncp-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898] uppercase tracking-wider">
                        <th class="text-left py-3 px-4">Nama</th>
                        <th class="text-left py-3 px-4 hidden md:table-cell">Slug</th>
                        <th class="text-left py-3 px-4 hidden lg:table-cell">Deskripsi</th>
                        <th class="text-center py-3 px-4">Aktif</th>
                        <th class="text-right py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.7)]">
                    @forelse($categories as $cat)
                    <tr class="hover:bg-[#FFFFFF]/[50] transition-colors">
                        <td class="py-3 px-4 font-medium text-[#102B22]">{{ $cat->name }}</td>
                        <td class="py-3 px-4 font-mono text-xs text-[#8FA898] hidden md:table-cell">{{ $cat->slug }}</td>
                        <td class="py-3 px-4 text-[#8FA898] text-xs hidden lg:table-cell max-w-xs truncate">{{ $cat->description ?? '-' }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium {{ $cat->is_active ? 'bg-green-500/15 text-green-600' : 'bg-[rgba(148,163,184,0.15)] text-[#8FA898]' }}">
                                {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('maintenance-categories.edit', $cat) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 bg-[#087A43]/10 hover:bg-[#087A43]/20 text-[#066536] text-xs font-medium rounded-lg transition-colors mr-1">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('maintenance-categories.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 text-red-400 hover:text-red-500 text-xs font-medium transition-colors">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-12 text-center text-[#8FA898] text-sm">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $categories->links() }}
</div>
@endsection
