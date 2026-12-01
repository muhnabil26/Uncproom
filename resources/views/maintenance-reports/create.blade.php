@extends('layouts.dashboard')

@section('title', 'Lapor Kerusakan')
@section('header-title', 'Buat Laporan Kerusakan')

@section('content')
<div class="max-w-3xl space-y-6 uncp-page-enter">

    <div>
        <h2 class="text-xl font-bold text-[#102B22]">Lapor Kerusakan Fasilitas</h2>
        <p class="text-sm text-[#8FA898] mt-0.5">Isi formulir di bawah untuk melaporkan kerusakan pada fasilitas ruangan kampus.</p>
    </div>

    <form method="POST" action="{{ route('maintenance-reports.store') }}" enctype="multipart/form-data" class="uncp-card p-6 space-y-5" id="reportForm">

        @csrf

        {{-- Row 1: Gedung & Ruangan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Gedung <span class="text-red-400">*</span></label>
                <select name="building_id" id="buildingSelect" required
                        class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                    <option value="">â€” Pilih Gedung â€”</option>
                    @foreach($buildings as $b)
                    <option value="{{ $b->id }}" {{ old('building_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
                @error('building_id')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Ruangan <span class="text-red-400">*</span></label>
                <select name="room_id" id="roomSelect" required disabled
                        class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43] disabled:opacity-50">
                    <option value="">â€” Pilih Ruangan â€”</option>
                </select>
                @error('room_id')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Row 2: Kategori & Nama Fasilitas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Kategori Kerusakan <span class="text-red-400">*</span></label>
                <select name="category_id" required
                        class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                    <option value="">â€” Pilih Kategori â€”</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id')==$cat->id?'selected':'' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Nama Fasilitas</label>
                <input type="text" name="facility_name" value="{{ old('facility_name') }}" placeholder="Contoh: AC Split 2 PK, Proyektor Epson"
                       class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                @error('facility_name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Title & Priority --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Judul Laporan <span class="text-red-400">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Singkat dan jelas" required
                       class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                @error('title')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-[#102B22] mb-1">Prioritas <span class="text-red-400">*</span></label>
                <select name="priority" required
                        class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">
                    <option value="low" {{ old('priority')==='low'?'selected':'' }}>Rendah</option>
                    <option value="medium" {{ old('priority')==='medium'?'selected':'' }}>Sedang</option>
                    <option value="high" {{ old('priority')==='high'?'selected':'' }}>Tinggi</option>
                </select>
                @error('priority')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Description --}}
        <div>
            <label class="block text-sm font-medium text-[#102B22] mb-1">Deskripsi Kerusakan <span class="text-red-400">*</span></label>
            <textarea name="description" rows="4" required placeholder="Jelaskan kerusakan secara rinciâ€¦"
                      class="w-full px-3 py-2.5 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40 focus:border-[#087A43]">{{ old('description') }}</textarea>
            @error('description')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
        </div>

        {{-- Photos --}}
        <div>
            <label class="block text-sm font-medium text-[#102B22] mb-1">Foto Bukti Kerusakan</label>
            <div class="border-2 border-dashed border-[rgba(226,232,240,0.9)] rounded-lg p-6 text-center cursor-pointer hover:border-[#087A43] transition-colors"
                 onclick="document.getElementById('photoInput').click()">
                <svg class="w-8 h-8 mx-auto text-[#087A43] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-sm text-[#8FA898]">Klik untuk unggah foto (JPG, PNG, WEBP, maks 5 MB)</p>
                <input type="file" id="photoInput" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewPhotos(this)">
            </div>
            <div id="photoPreview" class="flex flex-wrap gap-3 mt-3"></div>
        </div>

        {{-- Submit --}}
        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('maintenance-reports.index') }}"
               class="px-4 py-2.5 border border-[rgba(226,232,240,0.9)] text-[#64756B] text-sm rounded-lg hover:bg-[#FFFFFF] transition-colors">Batal</a>
            <button type="submit"
                    class="px-5 py-2.5 bg-[#16A34A] hover:bg-[#059669] text-white text-sm font-medium rounded-lg transition-colors shadow-md shadow-[#16A34A]/20">
                Kirim Laporan
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const buildingsData = {!! json_encode($buildings->map(fn($b) => [
    'id' => $b->id,
    'name' => $b->name,
    'rooms' => $b->rooms->map(fn($r) => ['id' => $r->id, 'code' => $r->code, 'name' => $r->name])->values(),
])->values()) !!};
const buildingSelect = document.getElementById('buildingSelect');
const roomSelect = document.getElementById('roomSelect');

buildingSelect.addEventListener('change', function(){
    const bid = parseInt(this.value);
    roomSelect.innerHTML = '<option value="">â€” Pilih Ruangan â€”</option>';
    if(!bid) { roomSelect.disabled = true; return; }
    roomSelect.disabled = false;
    const building = buildingsData.find(b => b.id === bid);
    if(building && building.rooms.length) {
        building.rooms.forEach(r => {
            const opt = document.createElement('option');
            opt.value = r.id;
            opt.textContent = `${r.name} (${r.code})`;
            if(@json(old('room_id', '')) == r.id) opt.selected = true;
            roomSelect.appendChild(opt);
        });
    } else {
        roomSelect.disabled = true;
    }
});
@if(old('building_id'))
    buildingSelect.dispatchEvent(new Event('change'));
@endif

function previewPhotos(input) {
    const preview = document.getElementById('photoPreview');
    preview.innerHTML = '';
    Array.from(input.files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'relative w-20 h-20 rounded-lg overflow-hidden border border-[#E0E9E2]';
            div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}
</script>
@endpush
@endsection
