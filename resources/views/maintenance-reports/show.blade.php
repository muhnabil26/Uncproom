@extends('layouts.dashboard')

@section('title', 'Detail Laporan â€” ' . $maintenance_report->report_number)
@section('header-title', $maintenance_report->report_number)

@section('content')
<div class="space-y-6 uncp-page-enter">

    {{-- Breadcrumb --}}
    <nav class="text-xs text-[#8FA898]">
        <a href="{{ route('maintenance-reports.index') }}" class="hover:text-[#087A43]">Pemeliharaan</a>
        <span class="mx-1">/</span>
        <span class="text-[#102B22]">{{ $maintenance_report->report_number }}</span>
    </nav>

    {{-- Header card --}}
    <div class="uncp-card p-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-[#102B22]">{{ $maintenance_report->title }}</h1>
                <p class="text-sm text-[#8FA898] mt-1">{{ $maintenance_report->report_number }} &middot; Dibuat {{ $maintenance_report->created_at->format('d M Y, H:i') }}</p>
            </div>
            <div class="flex gap-2 flex-shrink-0">
                @php
                    $st = $maintenance_report->status;
                    $badge = match($st){
                        'pending_verification'=>'bg-yellow-500/15 text-yellow-700 border border-yellow-500/25',
                        'verified'=>'bg-blue-500/15 text-blue-600 border border-blue-500/25',
                        'being_inspected'=>'bg-purple-500/15 text-purple-600 border border-purple-500/25',
                        'awaiting_repair'=>'bg-orange-500/15 text-orange-600 border border-orange-500/25',
                        'being_repaired'=>'bg-cyan-500/15 text-cyan-600 border border-cyan-500/25',
                        'completed'=>'bg-green-500/15 text-green-600 border border-green-500/25',
                        'rejected'=>'bg-red-500/15 text-red-500 border border-red-500/25',
                    };
                    $pri = match($maintenance_report->priority){
                        'high'=>'bg-red-500/15 text-red-600 border border-red-500/25',
                        'medium'=>'bg-yellow-500/15 text-yellow-700 border border-yellow-500/25',
                        'low'=>'bg-green-500/15 text-green-600 border border-green-500/25',
                    };
                @endphp
                <span class="px-2.5 py-1 rounded-md text-xs font-medium border {{ $badge }}">{{ $maintenance_report->statusLabel() }}</span>
                <span class="px-2.5 py-1 rounded-md text-xs font-medium border {{ $pri }}">{{ $maintenance_report->priorityLabel() }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left: Info --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Details Card --}}
            <div class="uncp-card p-5 space-y-4">
                <h3 class="font-semibold text-[#102B22] text-sm border-b border-[rgba(226,232,240,0.85)] pb-2">Detail Laporan</h3>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Pelapor</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->reporter?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Role Pelapor</span>
                        <span class="font-medium text-[#102B22]">{{ ucfirst(str_replace('-',' ', $maintenance_report->reporter?->role?->slug ?? '-')) }}</span>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Gedung</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->building?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Ruangan</span>
                        <a href="{{ route('rooms.show', $maintenance_report->room_id) }}" class="font-medium text-[#16A34A] hover:underline">{{ $maintenance_report->room?->name ?? '-' }} <span class="text-[#8FA898]">({{ $maintenance_report->room?->code ?? '-' }})</span></a>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Kategori</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->category?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Fasilitas</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->facility_name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Petugas Penanggung Jawab</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->assignedUser?->name ?? '<span class="italic text-[#8FA898]">Belum ditugaskan</span>' }}</span>
                    </div>
                    @if($maintenance_report->resolved_at)
                    <div>
                        <span class="text-[#8FA898] text-xs uppercase tracking-wider block">Tanggal Selesai</span>
                        <span class="font-medium text-[#102B22]">{{ $maintenance_report->resolved_at->format('d M Y, H:i') }}</span>
                    </div>
                    @endif
                </div>

                <div>
                    <span class="text-[#8FA898] text-xs uppercase tracking-wider block mb-1 block">Deskripsi</span>
                    <p class="text-sm text-[#64756B] whitespace-pre-wrap bg-[#FFFFFF] rounded-lg p-3">{{ $maintenance_report->description }}</p>
                </div>

                @if($maintenance_report->rejection_reason)
                <div class="bg-red-500/10 border border-red-500/20 rounded-lg p-3">
                    <span class="text-xs font-medium text-red-500 uppercase tracking-wider block mb-1">Alasan Penolakan</span>
                    <p class="text-sm text-red-400">{{ $maintenance_report->rejection_reason }}</p>
                </div>
                @endif

                @if($maintenance_report->resolution_notes)
                <div class="bg-green-500/10 border border-green-500/20 rounded-lg p-3">
                    <span class="text-xs font-medium text-green-600 uppercase tracking-wider block mb-1">Catatan Penanganan</span>
                    <p class="text-sm text-green-700">{{ $maintenance_report->resolution_notes }}</p>
                </div>
                @endif
            </div>

            {{-- Photos --}}
            <div class="uncp-card p-5">
                <h3 class="font-semibold text-[#102B22] text-sm border-b border-[rgba(226,232,240,0.85)] pb-2 mb-4">Dokumentasi Foto</h3>
                @if($maintenance_report->attachments->isEmpty())
                <p class="text-sm text-[#8FA898] italic">Belum ada foto yang diunggah.</p>
                @else
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($maintenance_report->attachments as $att)
                    <a href="{{ $att->url }}" target="_blank" class="group block rounded-lg overflow-hidden border border-[rgba(226,232,240,0.85)] hover:border-[#087A43] transition-colors">
                        <img src="{{ $att->url }}" alt="{{ $att->file_name }}" class="w-full h-32 object-cover group-hover:scale-105 transition-transform duration-200">
                        <p class="text-[10px] text-[#8FA898] px-2 py-1 truncate">{{ $att->file_name }}</p>
                    </a>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Timeline --}}
            <div class="uncp-card p-5">
                <h3 class="font-semibold text-[#102B22] text-sm border-b border-[rgba(226,232,240,0.85)] pb-2 mb-4">Riwayat Perubahan Status</h3>
                @if($maintenance_report->statusHistories->isEmpty())
                <p class="text-sm text-[#8FA898] italic">Belum ada riwayat perubahan.</p>
                @else
                <div class="space-y-3">
                    @foreach($maintenance_report->statusHistories as $hist)
                    <div class="flex gap-3 items-start">
                        <div class="w-2 h-2 rounded-full bg-[#087A43] mt-1.5 shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-medium text-[#102B22]">{{ $hist->user?->name ?? 'System' }}</span>
                                <span class="text-[#8FA898]">mengubah status</span>
                                <span class="font-mono text-[#087A43]">{{ $hist->from_status ? str_replace('_',' ',ucwords($hist->from_status)) : 'Baru' }}</span>
                                <span class="text-[#8FA898]">â†’</span>
                                <span class="font-mono text-[#16A34A] font-medium">{{ str_replace('_',' ',ucwords($hist->to_status)) }}</span>
                            </div>
                            @if($hist->note)
                            <p class="text-xs text-[#8FA898] mt-0.5">{{ $hist->note }}</p>
                            @endif
                            <span class="text-[10px] text-[#8FA898]">{{ $hist->created_at->format('d M Y, H:i') }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Right: Actions --}}
        <div class="space-y-4">
            <div class="uncp-card p-5">
                <h3 class="font-semibold text-[#102B22] text-sm mb-4">Aksi</h3>

                @can('update', $maintenance_report)
                <form method="POST" action="{{ route('maintenance-reports.update', $maintenance_report) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-[#8FA898] mb-1">Ubah Status</label>
                            <select name="status" class="w-full px-3 py-2 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40">
                                <option value="pending_verification" {{ $maintenance_report->status==='pending_verification'?'selected':'' }}>Menunggu Verifikasi</option>
                                <option value="verified" {{ $maintenance_report->status==='verified'?'selected':'' }}>Terverifikasi</option>
                                <option value="being_inspected" {{ $maintenance_report->status==='being_inspected'?'selected':'' }}>Sedang Diperiksa</option>
                                <option value="awaiting_repair" {{ $maintenance_report->status==='awaiting_repair'?'selected':'' }}>Menunggu Perbaikan</option>
                                <option value="being_repaired" {{ $maintenance_report->status==='being_repaired'?'selected':'' }}>Sedang Diperbaiki</option>
                                <option value="completed" {{ $maintenance_report->status==='completed'?'selected':'' }}>Selesai</option>
                                <option value="rejected" {{ $maintenance_report->status==='rejected'?'selected':'' }}>Ditolak</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#8FA898] mb-1">Prioritas</label>
                            <select name="priority" class="w-full px-3 py-2 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40">
                                <option value="low" {{ $maintenance_report->priority==='low'?'selected':'' }}>Rendah</option>
                                <option value="medium" {{ $maintenance_report->priority==='medium'?'selected':'' }}>Sedang</option>
                                <option value="high" {{ $maintenance_report->priority==='high'?'selected':'' }}>Tinggi</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#8FA898] mb-1">Tugaskan Petugas</label>
                            <select name="assigned_to" class="w-full px-3 py-2 border border-[rgba(226,232,240,0.9)] rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#087A43]/40">
                                <option value="">â€” Pilih Petugas â€”</option>
                                @foreach(\App\Models\User::with('role')->get() as $u)
                                @if($u->hasRole('admin'))
                                <option value="{{ $u->id }}" {{ $maintenance_report->assigned_to==$u->id?'selected':'' }}>{{ $u->name }}</option>
                                @endif
                                @endforeach
                            </select>
                        </div>

                        <div id="rejectionReasonBox" class="hidden">
                            <label class="block text-xs font-medium text-red-400 mb-1">Alasan Penolakan *</label>
                            <textarea name="rejection_reason" rows="2" placeholder="Wajib diisi jika status Ditolak"
                                      class="w-full px-3 py-2 border border-red-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-300/40">{{ old('rejection_reason') }}</textarea>
                        </div>

                        <div id="resolutionNotesBox" class="hidden">
                            <label class="block text-xs font-medium text-green-600 mb-1">Catatan Penanganan *</label>
                            <textarea name="resolution_notes" rows="2" placeholder="Wajib diisi jika status Selesai"
                                      class="w-full px-3 py-2 border border-green-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-green-300/40">{{ old('resolution_notes') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#8FA898] mb-1">Tambah Foto Dokumentasi</label>
                            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
                                   class="w-full text-xs text-[#8FA898] file:mr-2 file:py-1 file:px-3 file:rounded file:text-xs file:font-medium file:bg-[#087A43]/10 file:text-[#066536] file:border-0">
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="submit" class="flex-1 px-3 py-2 bg-[#16A34A] hover:bg-[#059669] text-white text-sm rounded-lg transition-colors">Simpan</button>
                        </div>
                    </div>
                </form>
                @endcan

                @can('delete', $maintenance_report)
                @if($maintenance_report->status === 'pending_verification')
                <form method="POST" action="{{ route('maintenance-reports.destroy', $maintenance_report) }}" class="mt-3 pt-3 border-t border-[rgba(226,232,240,0.85)]" onsubmit="return confirm('Yakin hapus laporan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-3 py-2 text-red-500 hover:bg-red-500/10 text-sm rounded-lg transition-colors border border-red-200 hover:border-red-300">
                        Hapus Laporan
                    </button>
                </form>
                @endif
                @endcan

                <a href="{{ route('maintenance-reports.index') }}"
                   class="mt-3 w-full block text-center px-3 py-2 text-sm text-[#8FA898] hover:text-[#102B22] transition-colors">
                    â† Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const statusSelect = document.querySelector('select[name="status"]');
const rejectionBox = document.getElementById('rejectionReasonBox');
const resolutionBox = document.getElementById('resolutionNotesBox');

statusSelect.addEventListener('change', function(){
    rejectionBox.classList.toggle('hidden', this.value !== 'rejected');
    resolutionBox.classList.toggle('hidden', this.value !== 'completed');
});
@if(in_array($maintenance_report->status, ['rejected', 'completed']))
    statusSelect.dispatchEvent(new Event('change'));
@endif
</script>
@endpush
@endsection
