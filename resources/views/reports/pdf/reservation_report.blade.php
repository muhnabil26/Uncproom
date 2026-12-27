<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>UNCP Room — {{ $title }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #1d4ed8;
        }
        .header h1 {
            font-size: 20px;
            margin: 0 0 5px 0;
            color: #1d4ed8;
        }
        .header p {
            margin: 2px 0;
            color: #666;
            font-size: 10px;
        }
        .filters {
            background: #f9fafb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 10px;
        }
        .filters strong {
            color: #374151;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #f3f4f6;
            padding: 8px 6px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #e5e7eb;
            font-size: 9px;
        }
        td {
            padding: 6px;
            border: 1px solid #e5e7eb;
        }
        .status-approved { color: #16a34a; font-weight: bold; }
        .status-pending { color: #ca8a04; font-weight: bold; }
        .status-rejected { color: #dc2626; font-weight: bold; }
        .status-cancelled { color: #6b7280; font-weight: bold; }
        .status-expired { color: #9ca3af; font-weight: bold; }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .empty-state {
            text-align: center;
            padding: 30px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN RESERVASI RUANGAN</h1>
        <p><strong>{{ $title }}</strong></p>
        <p>Dicetak pada: {{ $generated_at }}</p>
        <p>Oleh: {{ $user->name }} ({{ $user->role?->name ?? 'User' }})</p>
    </div>

    @if (!empty($filtered_by))
    <div class="filters">
        <strong>Filter yang diterapkan:</strong><br>
        @if(isset($filtered_by['start_date'])) Tanggal mulai: {{ $filtered_by['start_date'] }}<br>@endif
        @if(isset($filtered_by['end_date'])) Tanggal akhir: {{ $filtered_by['end_date'] }}<br>@endif
        @if(isset($filtered_by['building'])) Gedung ID: {{ $filtered_by['building'] }}<br>@endif
        @if(isset($filtered_by['room'])) Ruangan ID: {{ $filtered_by['room'] }}<br>@endif
        @if(isset($filtered_by['status'])) Status: {{ ucfirst($filtered_by['status']) }}<br>@endif
    </div>
    @endif

    @if ($data->isEmpty())
    <div class="empty-state">
        Tidak ada data reservasi sesuai filter yang dipilih.
    </div>
    @else
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Waktu</th>
                <th>Pemohon</th>
                <th>Ruangan</th>
                <th>Gedung</th>
                <th>Tujuan</th>
                <th>Status</th>
                <th>Peserta</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $index => $r)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $r->reservation_date?->format('d M Y') }}</td>
                <td>{{ $r->start_time }} - {{ $r->end_time }}</td>
                <td>{{ $r->user?->name ?? '-' }}</td>
                <td>{{ $r->room?->name ?? '-' }}</td>
                <td>{{ $r->room?->building?->name ?? '-' }}</td>
                <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">{{ \Illuminate\Support\Str::limit($r->purpose, 50) }}</td>
                <td class="status-{{ $r->status }}">{{ ucfirst($r->status) }}</td>
                <td>{{ $r->participant_count }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <div style="margin-top: 15px; text-align: right; font-size: 10px;">
        @if (!empty($is_truncated))
            <span style="color: #dc2626; font-weight: bold;">(Data dibatasi: menampilkan {{ $data->count() }} dari {{ $total_count }} total reservasi)</span>
        @else
            Total: {{ $data->count() }} reservasi
        @endif
    </div>
    @endif

    <div class="footer">
        <p>UNCP Room &copy; {{ date('Y') }} - Sistem Reservasi Ruangan Universitas Cokroaminoto Palopo</p>
        <p>Dokumen ini dibuat secara otomatis oleh sistem.</p>
    </div>
</body>
</html>
