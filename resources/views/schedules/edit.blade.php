@extends('layouts.app')

@section('title', 'Edit Jadwal Kuliah')
@section('header-title', 'Edit Jadwal')

@section('content')
<div class="max-w-xl space-y-6">
    <a href="{{ route('schedules.index') }}" class="uncp-back">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali
    </a>
    <h2 class="text-xl font-bold text-[#102B22]">Edit Jadwal</h2>

    <div class="uncp-card p-6 space-y-4">
        <form method="POST" action="{{ route('schedules.update', $schedule) }}">
            @csrf @method('PUT')

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="uncp-label">Ruangan <span class="text-red-400">*</span></label>
                    <select name="room_id" required class="uncp-select @error('room_id') error @enderror">
                        @foreach ($rooms as $r)
                        <option value="{{ $r->id }}" {{ old('room_id', $schedule->room_id) == $r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->capacity }} org)</option>
                        @endforeach
                    </select>
                    @error('room_id')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Mata Kuliah <span class="text-red-400">*</span></label>
                    <input type="text" name="subject_name" value="{{ old('subject_name', $schedule->subject_name) }}" required maxlength="255"
                        class="uncp-input @error('subject_name') error @enderror">
                    @error('subject_name')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="uncp-label">Dosen (via sistem)</label>
                    <select name="lecturer_id" class="uncp-select">
                        <option value="">Pilih dosen</option>
                        @foreach ($users as $u)
                        <option value="{{ $u->id }}" {{ old('lecturer_id', $schedule->lecturer_id) == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="uncp-label">Nama Dosen (manual)</label>
                    <input type="text" name="lecturer_name" value="{{ old('lecturer_name', $schedule->lecturer_name) }}" maxlength="255" class="uncp-input">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="uncp-label">Hari <span class="text-red-400">*</span></label>
                    <select name="day" required class="uncp-select @error('day') error @enderror">
                        @foreach (['senin','selasa','rabu','kamis','jumat','sabtu'] as $d)
                        <option value="{{ $d }}" {{ old('day', $schedule->day) === $d ? 'selected' : '' }}>{{ ucfirst($d) }}</option>
                        @endforeach
                    </select>
                    @error('day')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Jam Mulai <span class="text-red-400">*</span></label>
                    <input type="time" name="start_time" value="{{ old('start_time', $schedule->start_time) }}" required
                        class="uncp-input @error('start_time') error @enderror">
                    @error('start_time')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Jam Selesai <span class="text-red-400">*</span></label>
                    <input type="time" name="end_time" value="{{ old('end_time', $schedule->end_time) }}" required
                        class="uncp-input @error('end_time') error @enderror">
                    @error('end_time')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="uncp-label">Mulai Efektif <span class="text-red-400">*</span></label>
                    <input type="date" name="effective_start_date" value="{{ old('effective_start_date', $schedule->effective_start_date?->format('Y-m-d')) }}" required
                        class="uncp-input @error('effective_start_date') error @enderror">
                    @error('effective_start_date')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Sampai Efektif <span class="text-red-400">*</span></label>
                    <input type="date" name="effective_end_date" value="{{ old('effective_end_date', $schedule->effective_end_date?->format('Y-m-d')) }}" required
                        class="uncp-input @error('effective_end_date') error @enderror">
                    @error('effective_end_date')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="uncp-label">Semester <span class="text-red-400">*</span></label>
                    <input type="text" name="semester" value="{{ old('semester', $schedule->semester) }}" required maxlength="50"
                        class="uncp-input @error('semester') error @enderror">
                    @error('semester')<p class="uncp-error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="uncp-label">Tahun Ajaran <span class="text-red-400">*</span></label>
                <input type="text" name="academic_year" value="{{ old('academic_year', $schedule->academic_year) }}" required maxlength="20"
                    class="uncp-input @error('academic_year') error @enderror">
                @error('academic_year')<p class="uncp-error-text">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $schedule->is_active) ? 'checked' : '' }} id="is_active_sched_edit" class="w-4 h-4 rounded border-[#E0E9E2] bg-white text-[#087A43] focus:ring-[#087A43]/[30] cursor-pointer">
                <label for="is_active_sched_edit" class="text-sm text-[#64756B]">Aktif</label>
            </div>

            @error('time')<div class="uncp-alert uncp-alert--error">{{ $message }}</div>@enderror

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('schedules.index') }}" class="uncp-btn-secondary">Batal</a>
                <button type="submit" class="uncp-btn-primary">Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
