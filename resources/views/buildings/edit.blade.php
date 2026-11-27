@extends('layouts.app')

@section('title', 'Edit Gedung')
@section('header-title', 'Edit Gedung')

@section('content')
<div class="max-w-lg space-y-6">
    <a href="{{ route('buildings.index') }}" class="uncp-back">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali
    </a>
    <h2 class="text-xl font-bold text-[#102B22]">Edit Gedung</h2>

    <div class="uncp-card p-6 space-y-4">
        <form method="POST" action="{{ route('buildings.update', $building) }}">
            @csrf @method('PUT')

            <div>
                <label class="uncp-label">Kode Gedung <span class="text-red-400">*</span></label>
                <input type="text" name="code" value="{{ old('code', $building->code) }}" required maxlength="50"
                    class="uncp-input @error('code') error @enderror">
                @error('code')<p class="uncp-error-text">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="uncp-label">Nama Gedung <span class="text-red-400">*</span></label>
                <input type="text" name="name" value="{{ old('name', $building->name) }}" required maxlength="255"
                    class="uncp-input @error('name') error @enderror">
                @error('name')<p class="uncp-error-text">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="uncp-label">Lokasi</label>
                <input type="text" name="location" value="{{ old('location', $building->location) }}" maxlength="255" class="uncp-input">
            </div>

            <div>
                <label class="uncp-label">Deskripsi</label>
                <textarea name="description" rows="3" class="uncp-input">{{ old('description', $building->description) }}</textarea>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $building->is_active) ? 'checked' : '' }} id="is_active_edit" class="w-4 h-4 rounded border-[#E0E9E2] bg-white text-[#087A43] focus:ring-[#087A43]/[30] cursor-pointer">
                <label for="is_active_edit" class="text-sm text-[#64756B]">Aktif</label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('buildings.index') }}" class="uncp-btn-secondary">Batal</a>
                <button type="submit" class="uncp-btn-primary">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
