@extends('layouts.app')

@section('title', 'Edit Ruangan')
@section('header-title', 'Edit Ruangan')

@section('content')
<div class="max-w-xl space-y-6">
    <a href="{{ route('rooms.index') }}" class="uncp-back">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali
    </a>
    <h2 class="text-xl font-bold text-[#102B22]">Edit Ruangan</h2>

    <div class="uncp-card p-6 space-y-4">
        <form method="POST" action="{{ route('rooms.update', $room) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="uncp-label">Gedung <span class="text-red-400">*</span></label>
                    <select name="building_id" required class="uncp-select @error('building_id') error @enderror">
                        <option value="">Pilih gedung</option>
                        @foreach ($buildings as $b)
                        <option value="{{ $b->id }}" {{ old('building_id', $room->building_id) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                    @error('building_id')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Kode Ruangan <span class="text-red-400">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $room->code) }}" required maxlength="50"
                        class="uncp-input @error('code') error @enderror">
                    @error('code')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="uncp-label">Nama Ruangan <span class="text-red-400">*</span></label>
                <input type="text" name="name" value="{{ old('name', $room->name) }}" required maxlength="255"
                    class="uncp-input @error('name') error @enderror">
                @error('name')<p class="uncp-error-text">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="uncp-label">Jenis <span class="text-red-400">*</span></label>
                    <select name="type" required class="uncp-select @error('type') error @enderror">
                        <option value="ruangan" {{ old('type', $room->type) === 'ruangan' ? 'selected' : '' }}>Ruangan</option>
                        <option value="laboratorium" {{ old('type', $room->type) === 'laboratorium' ? 'selected' : '' }}>Laboratorium</option>
                    </select>
                    @error('type')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Kapasitas <span class="text-red-400">*</span></label>
                    <input type="number" name="capacity" value="{{ old('capacity', $room->capacity) }}" required min="1"
                        class="uncp-input @error('capacity') error @enderror">
                    @error('capacity')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="uncp-label">Lantai <span class="text-red-400">*</span></label>
                    <input type="number" name="floor" value="{{ old('floor', $room->floor) }}" required min="0"
                        class="uncp-input @error('floor') error @enderror">
                    @error('floor')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Foto Ruangan</label>
                    @if ($room->photo)
                    <div class="mb-2">
                        <img src="{{ $room->photo_url }}" alt="foto" class="h-16 w-16 object-cover rounded border border-[#E0E9E2]">
                        <p class="text-xs text-[#8FA898] mt-1">Klik "Perbarui" tanpa upload untuk mempertahankan foto lama.</p>
                    </div>
                    @endif
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"
                        class="w-full text-sm text-[#8FA898] file:mr-3 file:py-1.5 file:px-3 file:border-0 file:text-sm file:font-medium file:bg-[#087A43]/10 file:text-[#087A43] hover:file:bg-[#087A43]/[20] rounded-md">
                    @error('photo')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="uncp-label">Fasilitas</label>
                <div class="border border-[#E0E9E2] rounded-lg p-3 max-h-40 overflow-y-auto bg-[#FFFFFF]">
                    @forelse ($facilities as $f)
                    <label class="flex items-center gap-2 py-1 cursor-pointer">
                        <input type="checkbox" name="facility_ids[]" value="{{ $f->id }}" {{ in_array($f->id, old('facility_ids', $room->facilities->pluck('id')->toArray())) ? 'checked' : '' }} class="rounded border-[#E0E9E2] bg-white text-[#087A43] focus:ring-[#087A43]/[30] cursor-pointer">
                        <span class="text-sm text-[#64756B]">{{ $f->name }} <span class="text-[#8FA898] text-xs">{{ $f->category ?? '' }}</span></span>
                    </label>
                    @empty
                    <p class="text-sm text-[#8FA898]">Belum ada fasilitas.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <label class="uncp-label">Deskripsi</label>
                <textarea name="description" rows="2" class="uncp-input">{{ old('description', $room->description) }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('rooms.index') }}" class="uncp-btn-secondary">Batal</a>
                <button type="submit" class="uncp-btn-primary">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
