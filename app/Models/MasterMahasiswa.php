<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Master data NIM mahasiswa UNCP.
 *
 * Baris hasil generator NIM hanya menandai nomor yang mungkin dipakai; baris
 * tersebut BUKAN bukti bahwa NIM terdaftar di UNCP. Status tetap
 * `belum_diverifikasi` sampai dicocokkan dengan data resmi akademik.
 */
class MasterMahasiswa extends Model
{
    use HasFactory;

    public const STATUS_BELUM_DIVERIFIKASI = 'belum_diverifikasi';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_TIDAK_AKTIF = 'tidak_aktif';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_BELUM_DIVERIFIKASI,
        self::STATUS_AKTIF,
        self::STATUS_TIDAK_AKTIF,
    ];

    public const NIM_SEQUENCE_START = '2404411001';

    public const NIM_SEQUENCE_END = '2404411270';

    protected $table = 'master_mahasiswa';

    protected $fillable = [
        'nim',
        'nama',
        'program_studi',
        'status_mahasiswa',
    ];

    /**
     * Build an inclusive sequence of zero-padded NIM strings.
     *
     * @return array<int, string>
     */
    public static function nimSequence(string $start, string $end): array
    {
        $startInt = (int) $start;
        $endInt = (int) $end;

        if ($startInt > $endInt) {
            return [];
        }

        if (($endInt - $startInt) > 10000) {
            return [];
        }

        $length = max(strlen($start), strlen((string) $endInt));

        $sequence = [];

        for ($nim = $startInt; $nim <= $endInt; $nim++) {
            $sequence[] = str_pad((string) $nim, $length, '0', STR_PAD_LEFT);
        }

        return $sequence;
    }

    /** @return array<int, string> */
    public static function defaultNimSequence(): array
    {
        return self::nimSequence(self::NIM_SEQUENCE_START, self::NIM_SEQUENCE_END);
    }

    public function isAktif(): bool
    {
        return $this->status_mahasiswa === self::STATUS_AKTIF;
    }

    public function statusLabel(): string
    {
        return match ($this->status_mahasiswa) {
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_TIDAK_AKTIF => 'Tidak Aktif',
            default => 'Belum Diverifikasi',
        };
    }

    /**
     * @param  Builder<MasterMahasiswa>  $query
     * @return Builder<MasterMahasiswa>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('nim', 'like', "%{$term}%")
                ->orWhere('nama', 'like', "%{$term}%");
        });
    }

    /**
     * @param  Builder<MasterMahasiswa>  $query
     * @return Builder<MasterMahasiswa>
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (! in_array($status, self::STATUSES, true)) {
            return $query;
        }

        return $query->where('status_mahasiswa', $status);
    }
}
