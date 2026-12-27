<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class MaintenanceReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_number',
        'user_id',
        'building_id',
        'room_id',
        'category_id',
        'facility_name',
        'title',
        'description',
        'priority',
        'status',
        'assigned_to',
        'rejection_reason',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'user_id' => 'integer',
            'building_id' => 'integer',
            'room_id' => 'integer',
            'category_id' => 'integer',
            'assigned_to' => 'integer',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Alias matching default foreign-key naming convention for factory use */
    public function user(): BelongsTo
    {
        return $this->reporter();
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaintenanceCategory::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(MaintenanceStatusHistory::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'completed');
    }

    public function scopeByStatus($query, ?string $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }

        return $query;
    }

    public function scopeByPriority($query, ?string $priority)
    {
        if ($priority && in_array($priority, ['low', 'medium', 'high'], true)) {
            return $query->where('priority', $priority);
        }

        return $query;
    }

    public function scopeByCategoryId($query, ?int $categoryId)
    {
        if ($categoryId) {
            return $query->where('category_id', $categoryId);
        }

        return $query;
    }

    public function scopeAssignedToLab($query, int $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    /**
     * Scope laporan sesuai otorisasi pengguna (plan §3.3).
     *
     * Admin global melihat semua; petugas lab hanya laporan pada lab yang
     * ditugaskan; dosen/mahasiswa hanya laporan miliknya sendiri. Pivot
     * `lab_assignments` pada non-admin tidak menghasilkan akses apa pun
     * karena cabang petugas lab mensyaratkan role admin.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isGlobalAdmin()) {
            return $query;
        }

        if ($user->isLabOfficer()) {
            return $query->whereIn('room_id', $user->assignedLabIds());
        }

        return $query->where('user_id', $user->id);
    }

    public function scopeSearch($query, ?string $q)
    {
        if (! $q) {
            return $query;
        }

        return $query->where(function ($q2) use ($q) {
            $q2->where('report_number', 'like', "%{$q}%")
                ->orWhere('title', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")
                ->orWhereHas('reporter', fn ($sub) => $sub->where('name', 'like', "%{$q}%"))
                ->orWhereHas('room', fn ($sub) => $sub->where('name', 'like', "%{$q}%"));
        });
    }

    /**
     * Concurrency-safe report creation using a dedicated sequence table.
     *
     * All operations — sequence ensure, lock, read, increment, and report
     * insertion — run inside a single DB transaction so that if the report
     * insert fails the sequence counter rolls back as well.
     *
     * Laravel's built-in deadlock retry (attempts: 3) covers transient lock
     * contention. Unique constraint on report_number remains as defense-in-depth.
     */
    public static function createAtomic(array $attributes = []): static
    {
        return DB::transaction(function () use ($attributes) {
            $today = now()->toDateString();
            $date = str_replace('-', '', $today);

            // Read the highest suffix already present in maintenance_reports today.
            // If any reports exist (e.g. from the factory), the sequence counter
            // must start above them to avoid collision on first acquisition.
            $existingMax = (int) static::whereDate('created_at', $today)
                ->selectRaw('MAX(CAST(SUBSTR(report_number, 14) AS UNSIGNED)) as mx')
                ->value('mx');

            // Ensure a row exists for today; insertOrIgnore is the only
            // pre-lock write. The row's last_number may already be higher
            // than existingMax (from prior batches or rollbacks), so we
            // do NOT update it before acquiring the lock.
            DB::table('maintenance_sequence_numbers')
                ->insertOrIgnore(['sequence_date' => $today, 'last_number' => max(0, $existingMax)]);

            // Exclusive lock serialises concurrent transactions.
            // For SQLite this is a no-op (single-writer), but harmless.
            $row = DB::table('maintenance_sequence_numbers')
                ->where('sequence_date', $today)
                ->lockForUpdate()
                ->first();

            // Floor-protected increment: never below existing report suffixes.
            // row->last_number is the most recent committed value (post-lock).
            // existingMax is the floor from reports read before the lock.
            $baseNumber = max((int) $row->last_number, $existingMax);
            $nextNumber = $baseNumber + 1;

            // Atomically advance the counter while still holding the lock.
            DB::table('maintenance_sequence_numbers')
                ->where('id', $row->id)
                ->update([
                    'last_number' => $nextNumber,
                    'updated_at' => now(),
                ]);

            $number = sprintf('MNT-%s-%04d', $date, $nextNumber);

            $merged = array_merge([
                'status' => 'pending_verification',
                'priority' => 'medium',
                'report_number' => $number,
            ], $attributes);

            return static::create($merged);
        }, attempts: 3);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending_verification' => 'Menunggu Verifikasi',
            'verified' => 'Terverifikasi',
            'being_inspected' => 'Sedang Diperiksa',
            'awaiting_repair' => 'Menunggu Perbaikan',
            'being_repaired' => 'Sedang Diperbaiki',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
            default => ucfirst($this->priority),
        };
    }

    public function canBeModifiedBy(User $user): bool
    {
        if ($user->isGlobalAdmin()) {
            return true;
        }

        if ($user->canManageLab($this->room)) {
            return true;
        }

        return false;
    }
}
