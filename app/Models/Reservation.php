<?php

namespace App\Models;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'room_id',
        'reservation_date',
        'start_time',
        'end_time',
        'purpose',
        'lecturer_name',
        'participant_count',
        'status',
        'rejection_reason',
        'expire_at',
        'verification_token',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'expire_at' => 'datetime',
            'participant_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function logs()
    {
        return $this->hasMany(ReservationLog::class);
    }

    /**
     * Nama dosen pengajar mata kuliah yang terjadwal di ruangan reservasi ini
     * pada hari yang sama dengan tanggal reservasi.
     */
    public function roomLecturers(): Collection
    {
        if (! $this->reservation_date || ! $this->room_id) {
            return new Collection;
        }

        $carbonDate = Carbon::parse($this->reservation_date);
        $rawDay = $carbonDate->isoFormat('dddd');
        $dayMap = [
            'senin' => 'senin', 'selasa' => 'selasa', 'rabu' => 'rabu',
            'kamis' => 'kamis', 'jumat' => 'jumat', 'sabtu' => 'sabtu',
            'monday' => 'senin', 'tuesday' => 'selasa', 'wednesday' => 'rabu',
            'thursday' => 'kamis', 'friday' => 'jumat', 'saturday' => 'sabtu',
        ];
        $mappedDay = $dayMap[strtolower($rawDay)] ?? '';

        if ($mappedDay === '') {
            return new Collection;
        }

        return Schedule::where('room_id', $this->room_id)
            ->where('day', $mappedDay)
            ->where('is_active', true)
            ->whereDate('effective_start_date', '<=', $carbonDate)
            ->whereDate('effective_end_date', '>=', $carbonDate)
            ->get()
            ->map(fn (Schedule $s) => $s->lecturer_name ?? $s->lecturer?->name)
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Jadwal kuliah (dengan nama dosen) di ruangan tertentu pada hari
     * yang sama dengan tanggal yang diberikan, diurutkan jam mulai.
     *
     * @return Collection<int, array{subject: string, lecturer: string, start_time: string, end_time: string}>
     */
    public static function daySchedulesFor(int $roomId, string $date): Collection
    {
        $carbonDate = Carbon::parse($date);
        $rawDay = $carbonDate->isoFormat('dddd');
        $dayMap = [
            'senin' => 'senin', 'selasa' => 'selasa', 'rabu' => 'rabu',
            'kamis' => 'kamis', 'jumat' => 'jumat', 'sabtu' => 'sabtu',
            'monday' => 'senin', 'tuesday' => 'selasa', 'wednesday' => 'rabu',
            'thursday' => 'kamis', 'friday' => 'jumat', 'saturday' => 'sabtu',
        ];
        $mappedDay = $dayMap[strtolower($rawDay)] ?? '';

        if ($mappedDay === '') {
            return new Collection;
        }

        return Schedule::where('room_id', $roomId)
            ->where('day', $mappedDay)
            ->where('is_active', true)
            ->whereDate('effective_start_date', '<=', $carbonDate)
            ->whereDate('effective_end_date', '>=', $carbonDate)
            ->orderBy('start_time')
            ->get()
            ->map(fn (Schedule $s) => [
                'subject' => $s->subject_name,
                'lecturer' => $s->lecturer_name ?? $s->lecturer?->name,
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
            ])
            ->filter(fn (array $row) => filled($row['lecturer']))
            ->values();
    }

    /**
     * Aturan cutoff pengajuan: reservasi harus diajukan minimal 1 jam sebelum
     * waktu mulai (tepat 1 jam diperbolehkan). Perbandingan memakai waktu
     * server yang dipotong ke awal menit dan timezone aplikasi Asia/Jakarta.
     */
    public static function isWithinSubmissionWindow(string $date, string $startTime, ?Carbon $now = null): bool
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $reference = ($now ?? Carbon::now($timezone))->copy()->setTimezone($timezone)->startOfMinute();
        $start = Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$startTime, $timezone);

        if (! $start instanceof Carbon) {
            return false;
        }

        return $start->greaterThanOrEqualTo($reference->copy()->addHour());
    }

    /**
     * Jam mulai paling awal (H:i) yang valid untuk tanggal yang diberikan.
     * Mengembalikan null untuk tanggal mendatang (tidak dibatasi waktu sekarang)
     * maupun hari ini yang sudah tidak memiliki jam valid (melewati tengah malam).
     */
    public static function earliestStartForDate(string $date, ?Carbon $now = null): ?string
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $reference = ($now ?? Carbon::now($timezone))->copy()->setTimezone($timezone)->startOfMinute();
        $targetDate = Carbon::createFromFormat('!Y-m-d', $date, $timezone);

        if (! $targetDate instanceof Carbon || $targetDate->toDateString() !== $reference->toDateString()) {
            return null;
        }

        $earliest = $reference->copy()->addHour();

        return $earliest->toDateString() === $reference->toDateString() ? $earliest->format('H:i') : null;
    }

    protected function startTime(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value)->format('H:i') : null,
        );
    }

    protected function endTime(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value)->format('H:i') : null,
        );
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['pending', 'approved']);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isGlobalAdmin()) {
            return $query;
        }

        if ($user->isLabOfficer()) {
            return $query->whereIn('room_id', $user->assignedLabIds());
        }

        return $query->where('user_id', $user->id);
    }

    public function scopeDate($query, $date)
    {
        return $query->whereDate('reservation_date', $date);
    }

    public function isOverlappingWith(Schedule $schedule): bool
    {
        // Day must match
        $requestedDay = Carbon::parse($this->reservation_date)->translate()->isoFormat('dddd');
        $indonesianDays = [
            'Monday' => 'senin', 'Tuesday' => 'selasa', 'Wednesday' => 'rabu',
            'Thursday' => 'kamis', 'Friday' => 'jumat', 'Saturday' => 'sabtu',
        ];
        $mappedDay = $indonesianDays[$requestedDay] ?? '';

        if ($mappedDay !== $schedule->day) {
            return false;
        }

        // Check if reservation date falls within schedule effective dates
        $resDate = Carbon::parse($this->reservation_date);
        if ($resDate->lt($schedule->effective_start_date) || $resDate->gt($schedule->effective_end_date)) {
            return false;
        }

        // Time overlap check
        $thisStart = Carbon::parse($this->start_time);
        $thisEnd = Carbon::parse($this->end_time);
        $schedStart = Carbon::parse($schedule->start_time);
        $schedEnd = Carbon::parse($schedule->end_time);

        return $thisStart < $schedEnd && $thisEnd > $schedStart;
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Reservation $reservation) {
            // Reservasi yang dibuat langsung dengan status approved (mis. import
            // atau seeder) tetap harus memiliki token verifikasi QR.
            if ($reservation->status === 'approved' && ! $reservation->verification_token) {
                $reservation->verification_token = bin2hex(random_bytes(16));
            }
        });

        static::updating(function (Reservation $reservation) {
            // Generate a secure random token when status is first set to approved.
            if ($reservation->isDirty('status') && $reservation->status === 'approved' && ! $reservation->verification_token) {
                $reservation->verification_token = bin2hex(random_bytes(16));
            } elseif ($reservation->status !== 'approved') {
                // Invalidate token on cancellation, rejection, or expiry.
                $reservation->verification_token = null;
            }
        });
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('verification_token');
    }

    /**
     * Get the SVG QR code for this reservation's verification URL (Bacon v3).
     */
    public function getQrCodeSvgAttribute(): string
    {
        if (! $this->verification_token) {
            return '';
        }

        $renderer = new ImageRenderer(
            new RendererStyle(300, 4),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString(
            route('public.reservations.verify', $this->verification_token)
        );
    }

    /**
     * Get the verification URL for offline/public validation.
     */
    public function getVerificationUrlAttribute(): string
    {
        if (! $this->verification_token) {
            return '';
        }

        return route('public.reservations.verify', $this->verification_token);
    }

    /**
     * Generate QR Code as PNG data URL (for PDF/embedding) via Bacon v3.
     */
    public function getQrCodePngDataUriAttribute(): string
    {
        if (! $this->verification_token) {
            return '';
        }

        $renderer = new GDLibRenderer(
            200,
            10,
            'png',
            9,
            Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))
        );

        $pngData = (new Writer($renderer))->writeString(
            route('public.reservations.verify', $this->verification_token)
        );

        return 'data:image/png;base64,'.base64_encode($pngData);
    }

    public static function hasTimeConflict(int $roomId, string $date, string $startTime, string $end_time, ?int $excludeId = null): bool
    {
        $conflictingPending = self::where('room_id', $roomId)
            ->whereDate('reservation_date', $date)
            ->whereNotIn('status', ['cancelled', 'expired', 'rejected'])
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists();

        if ($conflictingPending) {
            return true;
        }

        // Also check active schedules on that day
        $requestedDay = Carbon::parse($date)->translate()->isoFormat('dddd');
        $indonesianDays = [
            'Monday' => 'senin', 'Tuesday' => 'selasa', 'Wednesday' => 'rabu',
            'Thursday' => 'kamis', 'Friday' => 'jumat', 'Saturday' => 'sabtu',
        ];
        $mappedDay = $indonesianDays[$requestedDay] ?? '';

        $overlappingSchedule = Schedule::where('room_id', $roomId)
            ->where('day', $mappedDay)
            ->where('is_active', true)
            ->where('effective_start_date', '<=', $date)
            ->where('effective_end_date', '>=', $date)
            ->whereRaw('? < end_time AND ? > start_time', [$startTime, $end_time])
            ->first();

        return $overlappingSchedule !== null;
    }

    public function scopeSearch($query, ?string $q)
    {
        if (! $q) {
            return $query;
        }

        return $query->where(function ($q2) use ($q) {
            $q2->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                ->orWhere('purpose', 'like', "%{$q}%");
        });
    }
}
