@extends('layouts.dashboard')

@section('title', 'Verifikasi Mahasiswa')

@section('page-title', 'Verifikasi Mahasiswa')
@section('page-subtitle', 'Kelola persetujuan pendaftaran mahasiswa baru')

@section('content')

{{-- Approval success flash --}}
@if (session('approval_success'))
<div class="mb-6 bg-green-50 border border-green-200 rounded-xl px-5 py-4">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-green-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div class="flex-1">
            <p class="text-sm font-semibold text-green-800">Persetujuan Berhasil</p>
            <p class="text-sm text-green-700 mt-1">
                Password sementara untuk
                <strong>{{ e(session('student_name') ?? '') }}</strong>
                (NIM {{ e(session('student_nim') ?? '') }}):
            </p>
            <div class="mt-2 flex items-center gap-2">
                <code class="text-sm bg-green-100 border border-green-300 rounded px-3 py-1.5 font-mono text-green-900 select-all">
                    {{ session('temp_password') ?? '' }}
                </code>
                <button type="button" onclick="copyTempPassword()" class="text-xs text-green-600 hover:text-green-800 underline">Salin</button>
            </div>
            <p class="text-xs text-green-600 mt-2">
                ⚠️ Bagikan password ini secara manual kepada mahasiswa. Password tidak akan ditampilkan lagi.
            </p>
        </div>
        <button onclick="this.closest('.mb-6').remove()" class="text-green-400 hover:text-green-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
@endif

@if (session('status') === 'rejected')
<div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl px-5 py-4">
    <p class="text-sm text-amber-700">
        <svg class="w-4 h-4 inline mr-1.5 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        Pendaftaran berhasil ditolak.
    </p>
</div>
@endif

@if (session('error'))
<div class="mb-6 bg-red-50 border border-red-200 rounded-xl px-5 py-4">
    <p class="text-sm text-red-700">{{ e(session('error')) }}</p>
</div>
@endif

{{-- Pending Students Tab --}}
<div class="bg-white border border-[#E0E9E2] rounded-xl shadow-sm mb-6">
    <div class="px-6 py-4 border-b border-[rgba(226,232,240,0.85)]">
        <h3 class="text-base font-semibold text-[#102B22]">
            Menunggu Persetujuan
            @if($pendingUsers->total() > 0)
            <span class="ml-2 inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                {{ $pendingUsers->total() }}
            </span>
            @endif
        </h3>
    </div>

    @if($pendingUsers->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-medium text-[#8FA898] uppercase tracking-wider border-b border-[rgba(226,232,240,0.85)]">
                    <th class="px-6 py-3">Nama</th>
                    <th class="px-6 py-3">NIM</th>
                    <th class="px-6 py-3">Fakultas</th>
                    <th class="px-6 py-3">Tanggal Daftar</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[rgba(226,232,240,0.7)]">
                @foreach($pendingUsers as $user)
                <tr class="hover:bg-[#FDF9ED] transition-colors">
                    <td class="px-6 py-4 font-medium text-[#102B22]">{{ e($user->name) }}</td>
                    <td class="px-6 py-4 font-mono text-xs text-[#8FA898]">{{ e($user->nim) }}</td>
                    <td class="px-6 py-4 text-[#64756B]">{{ e($user->fakultas ?? '-') }}</td>
                    <td class="px-6 py-4 text-[#8FA898] text-xs">
                        {{ $user->created_at->format('d M Y, H:i') }}
                    </td>
                    <td class="px-6 py-4 text-right">
                        <form action="{{ route('admin.student-verifications.approve', $user) }}" method="POST" class="inline" onsubmit="return confirm('Setujui pendaftaran {{ e($user->name) }}? Password sementara akan ditampilkan.')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-[#16A34A] hover:bg-[#047857] rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Setujui
                            </button>
                        </form>
                        <button type="button" onclick="openRejectModal({{ $user->id }}, '{{ addslashes(e($user->name)) }}')" class="ml-2 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Tolak
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-[rgba(226,232,240,0.85)]">
        {{ $pendingUsers->links() }}
    </div>
    @else
    <div class="px-6 py-12 text-center text-[#8FA898] text-sm">
        <svg class="w-10 h-10 mx-auto mb-3 text-[#087A43]/[50]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Tidak ada pendaftaran yang menunggu persetujuan.
    </div>
    @endif
</div>

{{-- Rejected Students Tab --}}
<div class="bg-white border border-[#E0E9E2] rounded-xl shadow-sm">
    <div class="px-6 py-4 border-b border-[rgba(226,232,240,0.85)]">
        <h3 class="text-base font-semibold text-[#102B22]">
            Ditolak
            @if($rejectedUsers->total() > 0)
            <span class="ml-2 inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                {{ $rejectedUsers->total() }}
            </span>
            @endif
        </h3>
    </div>

    @if($rejectedUsers->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-medium text-[#8FA898] uppercase tracking-wider border-b border-[rgba(226,232,240,0.85)]">
                    <th class="px-6 py-3">Nama</th>
                    <th class="px-6 py-3">NIM</th>
                    <th class="px-6 py-3">Fakultas</th>
                    <th class="px-6 py-3">Alasan Penolakan</th>
                    <th class="px-6 py-3 text-right">Tanggal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[rgba(226,232,240,0.7)]">
                @foreach($rejectedUsers as $user)
                <tr class="hover:bg-red-50/50 transition-colors">
                    <td class="px-6 py-4 font-medium text-[#102B22]">{{ e($user->name) }}</td>
                    <td class="px-6 py-4 font-mono text-xs text-[#8FA898]">{{ e($user->nim) }}</td>
                    <td class="px-6 py-4 text-[#64756B]">{{ e($user->fakultas ?? '-') }}</td>
                    <td class="px-6 py-4 text-red-600 text-xs">{{ e($user->rejection_reason ?? '—') }}</td>
                    <td class="px-6 py-4 text-[#8FA898] text-xs">
                        {{ $user->updated_at->format('d M Y, H:i') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-[rgba(226,232,240,0.85)]">
        {{ $rejectedUsers->links() }}
    </div>
    @else
    <div class="px-6 py-12 text-center text-[#8FA898] text-sm">
        <svg class="w-10 h-10 mx-auto mb-3 text-[#087A43]/[50]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/></svg>
        Tidak ada pendaftaran yang ditolak.
    </div>
    @endif
</div>

{{-- Reject Modal --}}
<div id="reject-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50" x-data>
    <div class="bg-white rounded-xl shadow-xl max-w-sm w-full mx-4 p-6">
        <h4 class="text-base font-semibold text-[#102B22] mb-4">Tolak Pendaftaran</h4>
        <p class="text-sm text-[#8FA898] mb-4" id="reject-modal-name"></p>
        <textarea id="reject-reason" rows="3" placeholder="Alasan penolakan (opsional)"
            class="w-full px-4 py-2.5 bg-white border border-[#E0E9E2] rounded-xl text-[#102B22] text-sm placeholder-[#8FA898] focus:outline-none focus:border-[#087A43] focus:ring-2 focus:ring-[#087A43]/[20] resize-none mb-4"></textarea>
        <div class="flex gap-3">
            <button onclick="closeRejectModal()" class="flex-1 py-2.5 rounded-xl text-sm font-medium text-[#64756B] bg-[#F5F8F5] hover:bg-[#EEF5EF] transition-colors">Batal</button>
            <button id="reject-submit-btn" onclick="submitReject()" class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white bg-red-500 hover:bg-red-600 transition-colors">Tolak</button>
        </div>
    </div>
</div>

<script>
var rejectTargetId = null;

function openRejectModal(userId, userName) {
    rejectTargetId = userId;
    document.getElementById('reject-modal-name').textContent = 'Anda akan menolak pendaftaran: ' + userName;
    document.getElementById('reject-reason').value = '';
    document.getElementById('reject-modal').classList.remove('hidden');
}

function closeRejectModal() {
    rejectTargetId = null;
    document.getElementById('reject-modal').classList.add('hidden');
}

function submitReject() {
    if (!rejectTargetId) return;
    var reason = document.getElementById('reject-reason').value.trim();
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/student-verifications/' + rejectTargetId + '/reject';
    form.innerHTML = '@csrf' + '<input type="hidden" name="reason" value="' + encodeURIComponent(reason) + '">';
    document.body.appendChild(form);
    form.submit();
}

function copyTempPassword() {
    var pw = document.querySelector('code').textContent.trim();
    navigator.clipboard.writeText(pw).then(function() {
        var btn = event.target;
        var orig = btn.textContent;
        btn.textContent = 'Tersalin!';
        setTimeout(function() { btn.textContent = orig; }, 2000);
    });
}

// Close modal on backdrop click
document.getElementById('reject-modal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
</script>

@endsection
