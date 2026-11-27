<?php

namespace App\Http\Controllers;

use App\Exports\ReservationExport;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportsController extends Controller
{
    /**
     * Tampilan halaman laporan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $type = $request->query('type', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $buildingId = $request->query('building');
        $roomId = $request->query('room');
        $status = $request->query('status');

        // Authorization check for export scope based on role
        $canExportAll = $user->hasRole('admin');

        return view('reports.index', compact(
            'type', 'startDate', 'endDate', 'buildingId', 'roomId', 'status',
            'canExportAll'
        ));
    }

    /**
     * Generate PDF report based on filters and authorization.
     */
    public function pdf(Request $request)
    {
        $user = $request->user();
        $filters = $request->only(['start_date', 'end_date', 'building', 'room', 'status']);

        $query = Reservation::query()
            ->with(['user:id,name,email,role_id', 'room:id,name,code,type,capacity,building'])
            ->whereNotNull('reservation_date');

        // Role-based access control for data scope
        if ($user->hasRole('mahasiswa')) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole('dosen')) {
            $query->where('user_id', $user->id);
        } elseif (! $user->hasRole('admin')) {
            abort(403, 'Unauthorized access to reports.');
        }

        // Apply filters
        if (! empty($filters['start_date'])) {
            $query->whereDate('reservation_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('reservation_date', '<=', $filters['end_date']);
        }
        if (! empty($filters['building'])) {
            $query->whereRelation('room.building', 'id', $filters['building']);
        }
        if (! empty($filters['room'])) {
            $query->where('room_id', $filters['room']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $reservations = $query->orderBy('reservation_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $reportTitle = 'Laporan Reservasi UNCP Room';
        $now = now()->format('d M Y H:i');

        $pdf = Pdf::loadView('reports.pdf.reservation_report', [
            'title' => $reportTitle,
            'generated_at' => $now,
            'filtered_by' => array_filter($filters),
            'data' => $reservations,
            'user' => $user,
        ]);

        return $pdf->download("laporan-reservasi-{$now}.pdf");
    }

    /**
     * Export Excel report with anti-formula injection protections.
     */
    public function excel(Request $request)
    {
        $user = $request->user();
        $filters = $request->only(['start_date', 'end_date', 'building', 'room', 'status']);

        // Authorization check similar to PDF
        if ($user->hasRole('mahasiswa')) {
            $scopeQuery = fn ($q) => $q->where('user_id', $user->id);
        } elseif ($user->hasRole('dosen')) {
            $scopeQuery = fn ($q) => $q->where('user_id', $user->id);
        } elseif ($user->hasRole('admin')) {
            $scopeQuery = fn ($q) => $q;
        } else {
            abort(403, 'Unauthorized access to reports.');
        }

        $query = Reservation::query()
            ->with(['user:id,name,email,role_id', 'room:id,name,code,type,capacity,building'])
            ->where($scopeQuery)
            ->whereNotNull('reservation_date');

        if (! empty($filters['start_date'])) {
            $query->whereDate('reservation_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('reservation_date', '<=', $filters['end_date']);
        }
        if (! empty($filters['building'])) {
            $query->whereRelation('room.building', 'id', $filters['building']);
        }
        if (! empty($filters['room'])) {
            $query->where('room_id', $filters['room']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $reservations = $query->orderBy('reservation_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Prepare data safe for Excel (escape formula injection by prefixing strings starting with special chars)
        $safeData = [];
        foreach ($reservations as $r) {
            $row = [
                'ID' => $r->id,
                'Tanggal' => $r->reservation_date?->format('Y-m-d'),
                'Waktu' => $r->start_time.' – '.$r->end_time,
                'Tujuan' => $this->escapeExcelValue((string) $r->purpose),
                'Nama Pemohon' => $this->escapeExcelValue((string) $r->user?->name),
                'Email' => $this->escapeExcelValue((string) $r->user?->email),
                'Ruangan' => $this->escapeExcelValue((string) ($r->room?->name ?? '')),
                'Gedung' => $this->escapeExcelValue((string) ($r->room?->building?->name ?? '')),
                'Kode Ruangan' => $this->escapeExcelValue((string) ($r->room?->code ?? '')),
                'Jumlah Peserta' => $r->participant_count,
                'Status' => $r->status,
                'Dibuat Pada' => $r->created_at?->format('Y-m-d H:i:s'),
            ];
            $safeData[] = $row;
        }

        $filename = 'laporan-reservasi-'.now()->format('Y-m-d_H-i-s').'.xlsx';

        return Excel::download(new ReservationExport($safeData), $filename);
    }

    /**
     * Prevent XLS/XLSX formula injection by prefixing dangerous leading characters.
     */
    private function escapeExcelValue(string $value): string
    {
        // Characters that could trigger a formula in Excel: = + - @
        $prefixes = ['=', '+', '-', '@'];
        foreach ($prefixes as $prefix) {
            if (str_starts_with(trim($value), $prefix)) {
                return "'{$value}";
            }
        }

        return $value;
    }
}
