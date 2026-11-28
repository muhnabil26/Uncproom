<?php

namespace App\Exports;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReservationExport implements FromQuery, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    /** @var Builder<Reservation> */
    protected Builder $query;

    /**
     * @param  Builder<Reservation>  $query
     */
    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    /**
     * Return the query builder whose rows should be exported.
     *
     * maatwebsite/excel walks this via chunk(), so ORDER BY must have a
     * deterministic unique tie-breaker (id) — already set in the controller.
     */
    public function query(): Builder
    {
        return $this->query;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Tanggal',
            'Waktu',
            'Tujuan',
            'Nama Pemohon',
            'Email',
            'Ruangan',
            'Gedung',
            'Kode Ruangan',
            'Jumlah Peserta',
            'Status',
            'Dibuat Pada',
        ];
    }

    /**
     * Map one Reservation model into a single Excel row.
     *
     * Keeps the same shape as the original FromArray implementation so
     * existing tests that inspect sharedStrings / cell values stay valid.
     */
    public function map($row): array
    {
        /* @var Reservation $row */
        return [
            'ID' => $row->id,
            'Tanggal' => $row->reservation_date?->format('Y-m-d'),
            'Waktu' => $row->start_time.' – '.$row->end_time,
            'Tujuan' => $this->escapeExcelValue((string) $row->purpose),
            'Nama Pemohon' => $this->escapeExcelValue((string) $row->user?->name),
            'Email' => $this->escapeExcelValue((string) $row->user?->email),
            'Ruangan' => $this->escapeExcelValue((string) ($row->room?->name ?? '')),
            'Gedung' => $this->escapeExcelValue((string) ($row->room?->building?->name ?? '')),
            'Kode Ruangan' => $this->escapeExcelValue((string) ($row->room?->code ?? '')),
            'Jumlah Peserta' => $row->participant_count,
            'Status' => $row->status,
            'Dibuat Pada' => $row->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        // Header style - style entire header row directly
        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'E5E7EB'],
            ],
        ]);

        // Auto-size columns
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return null;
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
