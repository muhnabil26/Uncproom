@extends('layouts.dashboard')

@section('title', 'Edit Kategori')
@section('header-title', 'Edit ' . $maintenance_category->name)

@section('content')
<div class="max-w-xl uncp-page-enter">
    <nav class="text-xs text-[#8FA898] mb-4">
        <a href="{{ route('maintenance-categories.index') }}" class="hover:text-[#087A43]">Kategori</a>
        <span class="mx-1">/</span>
        <span class="text-[#102B22]">Edit</span>
    </nav>

    <div class="uncp-card p-6">
        <h2 class="text-lg font-bold text-[#102B22] mb-4">Edit Kategori</h2>
        <form method="POST" action="{{ route('maintenance-categories.update', $maintenance_category) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Nama Kategori <span class="text-red-400">*</span></label>
                <input type="text" name="name" value="{{ old('name', $maintenance_category->name) }}" required
                       class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Deskripsi</label>
                <textarea name="description" rows="3"
                          class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">{{ old('description', $maintenance_category->description) }}</textarea>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="isActive" value="1" {{ old('is_active', $maintenance_category->is_active)?'checked':'' }}
                       class="w-4 h-4 rounded border-[#E0E9E2] text-[#087A43] focus:ring-[#087A43]">
                <label for="isActive" class="text-sm text-[#64756B]">Aktif</label>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('maintenance-categories.index') }}" class="px-4 py-2.5 border border-[rgba(226,232,240,0.9)] text-[#64756B] text-sm rounded-lg hover:bg-[#FFFFFF] transition-colors">Batal</a>
                <button type="submit" class="px-5 py-2.5 bg-[#16A34A] hover:bg-[#059669] text-white text-sm font-medium rounded-lg transition-colors">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
