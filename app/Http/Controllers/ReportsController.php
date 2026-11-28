<?php

namespace App\Http\Controllers;

use App\Exports\ReservationExport;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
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
        $filters = $request->only(['start_date', 'end_date', 'building', 'room', 'status']);

        // Validate date range — returns 422 rather than letting MySQL choke
        // on garbage strings (which previously yielded HTTP 500 via error 1525).
        ['start' => $start, 'end' => $end] = self::validateDateRange($filters);
        $filters['start_date'] = $start;
        $filters['end_date'] = $end;

        $user = $request->user();
        $query = $this->scopedQuery($user, $filters);

        $pdfMaxRows = config('reports.pdf_max_rows', 1000);
        $isTruncated = false;

        // Fetch capped dataset to detect truncation.
        $totalBeforeCap = (clone $query)->count();
        $reservations = $query->limit($pdfMaxRows)->get();

        if ($reservations->count() >= $pdfMaxRows && $totalBeforeCap > $pdfMaxRows) {
            $isTruncated = true;
        }

        $reportTitle = 'Laporan Reservasi UNCP Room';
        // Use URL-safe timestamp (Y-m-d_H-i-s) — avoids ':' in filename (Windows-incompatible).
        $now = now()->format('Y-m-d_H-i-s');

        $pdf = Pdf::loadView('reports.pdf.reservation_report', [
            'title' => $reportTitle,
            'generated_at' => $now,
            'filtered_by' => array_filter($filters),
            'data' => $reservations,
            'user' => $user,
            'is_truncated' => $isTruncated,
            'total_count' => $totalBeforeCap,
        ]);

        return $pdf->download("laporan-reservasi-{$now}.pdf");
    }

    /**
     * Export Excel report with anti-formula injection protections.
     *
     * Uses FromQuery + WithChunkReading to stream rows without
     * building a full in-memory array copy of all N reservations.
     */
    public function excel(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'building', 'room', 'status']);

        // Same date-range validation as pdf() above.
        ['start' => $start, 'end' => $end] = self::validateDateRange($filters);
        $filters['start_date'] = $start;
        $filters['end_date'] = $end;

        $user = $request->user();
        $query = $this->scopedQuery($user, $filters);

        $excelMaxRows = config('reports.excel_max_rows', 5000);
        $query->limit($excelMaxRows);

        $filename = 'laporan-reservasi-'.now()->format('Y-m-d_H-i-s').'.xlsx';

        return Excel::download(new ReservationExport($query), $filename);
    }

    /**
     * Parse and validate start/end_date filters.
     *
     * Returns raw values unchanged when absent/null/empty; throws ValidationException
     * (yielding HTTP 422) when present but malformed or inconsistent.
     *
     * @return array{start: mixed, end: mixed}
     */
    private static function validateDateRange(array $filters): array
    {
        $start = $filters['start_date'] ?? null;
        $end = $filters['end_date'] ?? null;

        if ($start !== null && $start !== '') {
            try {
                CarbonImmutable::parse($start);
            } catch (\Throwable) {
                throw new ValidationException(
                    Validator::make(['start_date' => $start], ['start_date' => 'date'])
                );
            }
        }

        if ($end !== null && $end !== '') {
            try {
                CarbonImmutable::parse($end);
            } catch (\Throwable) {
                throw new ValidationException(
                    Validator::make(['end_date' => $end], ['end_date' => 'date'])
                );
            }
        }

        if ($start !== null && $start !== '' && $end !== null && $end !== '' && $start > $end) {
            throw new ValidationException(
                Validator::make(['end_date' => $end], ['end_date' => 'after_or_equal:start_date'])
            );
        }

        return ['start' => $start, 'end' => $end];
    }

    /**
     * Build a role-scoped, filter-applied, index-friendly query builder.
     *
     * Replaces duplicated scoping logic that previously lived inside
     * pdf() and excel() separately (audit D-6). Also changes date
     * comparisons from whereDate() (which wraps the column in a
     * function and bypasses the reservations_reservation_date_index
     * added in Stage A) to direct DATE-column comparisons.
     */
    private function scopedQuery(object $user, array $filters): Builder
    {
        $query = Reservation::query()
            ->with(['user:id,name,email,role_id', 'room:id,name,code,type,capacity,building'])
            ->whereNotNull('reservation_date')
            ->orderBy('reservation_date', 'desc')
            // Stable tie-breaker required by maatwebsite/excel FromQuery chunking
            // (avoids row skipping/duplication when reservation_date + created_at tie).
            ->orderBy('id', 'asc');

        // Role-based access control for data scope
        if ($user->hasRole('mahasiswa')) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole('dosen')) {
            $query->where('user_id', $user->id);
        } elseif (! $user->hasRole('admin')) {
            abort(403, 'Unauthorized access to reports.');
        }

        // Apply filters — use direct DATE comparisons so the index added in
        // Stage A (reservations_reservation_date_index) is actually used.
        if (! empty($filters['start_date'])) {
            $query->where('reservation_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->where('reservation_date', '<=', $filters['end_date']);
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

        return $query;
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
