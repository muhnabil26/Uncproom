@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('header-title', 'Admin')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Dashboard Admin</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Ringkasan statistik operasional dan reservasi kampus UNCP.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reservations.index') }}"
               class="px-3.5 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-lg shadow-[#087A43]/[25]">
                Kelola Reservasi
            </a>
            <a href="{{ route('calendar.index') }}"
               class="px-3.5 py-2 bg-white hover:bg-[#FFFFFF] border border-[#E0E9E2] text-[#64756B] text-sm font-medium rounded-lg transition-colors">
                Kalender
            </a>
        </div>
    </div>

    {{-- MASTER STATS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('buildings.index') }}" class="uncp-stat-card block bg-white hover:bg-[#FFFFFF] border border-[rgba(226,232,240,0.85)] hover:border-[#087A43]/30 rounded-xl p-4 group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Gedung</span>
                <div class="w-8 h-8 rounded-lg bg-[#087A43]/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_buildings'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1 group-hover:text-[#087A43]/70 transition-colors">Total gedung kampus &rarr;</p>
        </a>

        <a href="{{ route('rooms.index') }}" class="uncp-stat-card block bg-white hover:bg-[#FFFFFF] border border-[rgba(226,232,240,0.85)] hover:border-[#16A34A]/[30] rounded-xl p-4 group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Ruangan</span>
                <div class="w-8 h-8 rounded-lg bg-[#16A34A]/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#16A34A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_rooms'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1 group-hover:text-[#16A34A]/70 transition-colors">Total ruangan tersedia &rarr;</p>
        </a>

        <div class="uncp-stat-card bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Pengguna</span>
                <div class="w-8 h-8 rounded-lg bg-purple-500/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_users'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1">Pengguna terdaftar</p>
        </div>

        <a href="{{ route('reservations.index') }}" class="uncp-stat-card block bg-white hover:bg-[#FFFFFF] border border-[rgba(226,232,240,0.85)] hover:border-emerald-500/30 rounded-xl p-4 group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Reservasi</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#16A34A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_reservations'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1 group-hover:text-[#16A34A]/70 transition-colors">Semua reservasi &rarr;</p>
        </a>
    </div>

    {{-- RESERVATION STATUS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
        @php
            $statusCards = [
                ['key'=>'pending_reservations','label'=>'Menunggu','color'=>'yellow','bg'=>'bg-yellow-500/10','border'=>'border-yellow-500/20','text'=>'text-yellow-400','hover'=>'hover:border-yellow-500/40','link'=>route('reservations.index',['status'=>'pending'])],
                ['key'=>'approved_reservations','label'=>'Disetujui','color'=>'green','bg'=>'bg-green-500/10','border'=>'border-green-500/20','text'=>'text-green-400','hover'=>'hover:border-green-500/40','link'=>route('reservations.index',['status'=>'approved'])],
                ['key'=>'rejected_reservations','label'=>'Ditolak','color'=>'red','bg'=>'bg-red-500/10','border'=>'border-red-500/20','text'=>'text-red-400','hover'=>'hover:border-red-500/40','link'=>route('reservations.index',['status'=>'rejected'])],
                ['key'=>'cancelled_reservations','label'=>'Dibatalkan','color'=>'gray','bg'=>'bg-[rgba(148,163,184,0.10)]','border'=>'border-[rgba(148,163,184,0.20)]','text'=>'text-[#8FA898]','hover'=>'hover:border-[#BFDBBE]/40','link'=>route('reservations.index',['status'=>'cancelled'])],
                ['key'=>'expired_reservations','label'=>'Kedaluwarsa','color'=>'slate','bg'=>'bg-slate-500/10','border'=>'border-slate-500/20','text'=>'text-slate-400','hover'=>'hover:border-slate-400/40','link'=>route('reservations.index',['status'=>'expired'])],
            ];
        @endphp
        @foreach ($statusCards as $card)
        <a href="{{ $card['link'] }}" class="uncp-stat-card block {{ $card['bg'] }} {{ $card['border'] }} {{ $card['hover'] }} border rounded-xl p-3 transition-all">
            <p class="text-[11px] font-medium {{ $card['text'] }}">{{ $card['label'] }}</p>
            <p class="text-xl font-bold text-[#102B22] mt-0.5">{{ $stats[$card['key']] }}</p>
        </a>
        @endforeach
    </div>

    {{-- CHARTS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border border-[rgba(226,232,240,0.85)] rounded-xl p-5">
            <h3 class="font-semibold text-[#102B22] text-sm mb-4">Distribusi Status Reservasi</h3>
            <div class="h-64"><canvas id="statusChartCanvas"></canvas></div>
        </div>
        <div class="bg-white border border border-[rgba(226,232,240,0.85)] rounded-xl p-5">
            <h3 class="font-semibold text-[#102B22] text-sm mb-4">Penggunaan Ruangan Teratas (Reservasi Disetujui)</h3>
            <div class="h-64"><canvas id="roomUsageCanvas"></canvas></div>
        </div>
    </div>

    {{-- RECENT TABLE --}}
    <div class="bg-white border border-[rgba(226,232,240,0.85)] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E0E9E2] flex items-center justify-between">
            <h3 class="font-semibold text-[#102B22] text-sm">Aktivitas Reservasi Terbaru</h3>
            <a href="{{ route('reservations.index') }}" class="text-xs text-[#087A43] hover:text-[#066536] transition-colors">Lihat Semua &rarr;</a>
        </div>
        @if ($recentReservations->isEmpty())
        <div class="p-8 text-center text-sm text-[#8FA898]">Belum ada aktivitas reservasi.</div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898]">
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Ruangan</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5">Status</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.85)]">
                    @foreach ($recentReservations as $r)
                    <tr class="hover:bg-[var(--color-primary-muted)] transition-colors">
                        <td class="py-3 px-5 font-medium text-[#102B22] whitespace-nowrap">{{ $r->reservation_date?->format('d M Y') }}</td>
                        <td class="py-3 px-5 text-[#64756B]">{{ $r->user?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#64756B]">{{ $r->room?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs hidden md:table-cell">{{ $r->start_time }} – {{ $r->end_time }}</td>
                        <td class="py-3 px-5">
                            @php
                                $badge = match($r->status) {
                                    'pending' => 'bg-yellow-500/15 text-yellow-300 border border-yellow-500/25',
                                    'approved' => 'bg-green-500/15 text-green-300 border border-green-500/25',
                                    'rejected' => 'bg-red-500/15 text-red-300 border border-red-500/25',
                                    'cancelled' => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                    'expired' => 'bg-slate-500/15 text-slate-300 border border-slate-500/25',
                                    default => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $badge }}">{{ ucfirst($r->status) }}</span>
                        </td>
                        <td class="py-3 px-5 text-right">
                            <a href="{{ route('reservations.show', $r) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartFont = { family: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif", size: 11 };
    const tickColor = '#8A8A7A';
    const gridColor = 'rgba(226,232,240,0.85)';

    // Doughnut — Status distribution
    const statusCtx = document.getElementById('statusChartCanvas');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: @json($statusChart['labels']),
                datasets: [{
                    data: @json($statusChart['data']),
                    backgroundColor: ['#eab308','#22c55e','#ef4444','#6b7280','#8FA898'],
                    borderWidth: 3,
                    hoverBorderColor: '#ffffff',
                    hoverBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 14, font: chartFont, color: tickColor } },
                    tooltip: { titleColor: '#EEF5EF', bodyColor: '#8FA898', borderColor: 'rgba(255,255,255,0.1)', borderWidth: 1, cornerRadius: 8, padding: 10 }
                }
            }
        });
    }

    // Bar — Room usage
    const roomCtx = document.getElementById('roomUsageCanvas');
    if (roomCtx) {
        new Chart(roomCtx, {
            type: 'bar',
            data: {
                labels: @json($roomUsage->pluck('name')),
                datasets: [{
                    label: 'Reservasi Disetujui',
                    data: @json($roomUsage->pluck('reservations_count')),
                    backgroundColor: 'rgba(59, 130, 246, 0.75)',
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { ticks: { font: chartFont, color: tickColor, maxRotation: 30, minRotation: 10 }, grid: { display: false }, border: { color: gridColor } },
                    y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: chartFont, color: tickColor }, grid: { color: gridColor }, border: { display: false } }
                },
                plugins: { legend: { display: false }, tooltip: { titleColor: '#EEF5EF', bodyColor: '#8FA898', borderColor: 'rgba(255,255,255,0.1)', borderWidth: 1, cornerRadius: 8, padding: 10 } }
            }
        });
    }
});
</script>
@endpush
@endsection
