<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        // Scope di level query: admin global melihat semua, petugas lab hanya
        // lab yang ditugaskan, mahasiswa/dosen hanya reservasi miliknya.
        $query = Reservation::query()
            ->with(['user:id,name,email', 'room:id,name,code,type,capacity'])
            ->visibleTo($user)
            ->latest();

        $search = request('search');
        if ($search) {
            $query->search($search);
        }

        $status = request('status');
        if ($status) {
            $query->where('status', $status);
        }

        $userId = request('user');
        if ($userId && $user->isGlobalAdmin()) {
            $query->where('user_id', $userId);
        }

        $reservations = $query->paginate(15)->withQueryString();
        $users = $user->isGlobalAdmin()
            ? User::with('role')->orderBy('name')->get()
            : [];

        return view('reservations.index', compact('reservations', 'users'));
    }

    public function create(Request $request): View
    {
        $rooms = Room::with('building')->active()->orderBy('name')->get();
        $roomOptions = $rooms->map(function ($r) {
            return [
                'id' => $r->id,
                'name' => $r->name,
                'code' => $r->code,
                'type' => $r->type,
                'capacity' => $r->capacity,
                'floor' => $r->floor,
                'building' => $r->building ? $r->building->name : null,
            ];
        })->values()->toArray();

        $prefillRoomId = null;
        $requestedRoomId = $request->query('room_id');

        if ((is_string($requestedRoomId) || is_int($requestedRoomId))
            && preg_match('/^\d+$/', (string) $requestedRoomId) === 1) {
            $candidateRoomId = (int) $requestedRoomId;

            if ($rooms->contains(fn (Room $room): bool => (int) $room->id === $candidateRoomId)) {
                $prefillRoomId = $candidateRoomId;
            }
        }

        $prefillDate = null;
        $requestedDate = $request->query('reservation_date');

        if (is_string($requestedDate)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $requestedDate, $matches) === 1
            && checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $requestedDate);

            if (! $parsedDate->lt(Carbon::today())
                && ! Holiday::whereDate('date', $requestedDate)->exists()) {
                $prefillDate = $requestedDate;
            }
        }

        $now = Carbon::now(config('app.timezone'));
        $todayMinStart = Reservation::earliestStartForDate(Carbon::today()->format('Y-m-d'), $now);
        $cutoffNowMinutes = $now->format('H:i');

        return view('reservations.create', compact(
            'rooms',
            'roomOptions',
            'prefillRoomId',
            'prefillDate',
            'todayMinStart',
            'cutoffNowMinutes',
        ));
    }

    /**
     * Double-booking safe creation using DB transaction + lockForUpdate().
     */
    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $room = Room::findOrFail($data['room_id']);

        // Validate capacity
        if ($data['participant_count'] > $room->capacity) {
            return back()
                ->withErrors(['participant_count' => 'Jumlah peserta melebihi kapasitas ruangan ('.$room->capacity.' orang).'])
                ->withInput();
        }

        // Validate not in the past
        if (Carbon::parse($data['reservation_date'])->lt(Carbon::today())) {
            return back()
                ->withErrors(['reservation_date' => 'Tanggal reservasi tidak boleh di masa lalu.'])
                ->withInput();
        }

        // Validate 1-hour submission cutoff (date + start_time combined, server time)
        if (! Reservation::isWithinSubmissionWindow($data['reservation_date'], $data['start_time'])) {
            return back()
                ->withErrors(['start_time' => 'Reservasi harus diajukan minimal 1 jam sebelum jam mulai. Jam mulai yang dipilih terlalu dekat dengan waktu sekarang atau sudah lewat.'])
                ->withInput();
        }

        // Check holiday
        if (Holiday::whereDate('date', $data['reservation_date'])->exists()) {
            return back()
                ->withErrors(['reservation_date' => 'Tanggal tersebut merupakan hari libur kampus. Reservasi tidak dapat diajukan.'])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Lock the room row to prevent race conditions (SQLite ignores lockForUpdate but MySQL respects it)
            $lockedRoom = Room::where('id', $room->id)->lockForUpdate()->first();
            if (! $lockedRoom || ! $lockedRoom->is_active) {
                DB::rollBack();

                return back()->withErrors(['room_id' => 'Ruangan tidak tersedia.']);
            }

            // Map reservation date to Indonesian day name
            // Carbon uses locale-aware day names; handle both ID and EN output
            $carbonDate = Carbon::parse($data['reservation_date']);
            $rawDay = $carbonDate->isoFormat('dddd');
            $dayMap = [
                'senin' => 'senin', 'senin' => 'senin',
                'selasa' => 'selasa', 'Selasa' => 'selasa',
                'rabu' => 'rabu', 'Rabu' => 'rabu',
                'kamis' => 'kamis', 'Kamis' => 'kamis',
                'jumat' => 'jumat', 'Jumat' => 'jumat',
                'sabtu' => 'sabtu', 'Sabtu' => 'sabtu',
                'monday' => 'senin', 'Monday' => 'senin',
                'tuesday' => 'selasa', 'Tuesday' => 'selasa',
                'wednesday' => 'rabu', 'Wednesday' => 'rabu',
                'thursday' => 'kamis', 'Thursday' => 'kamis',
                'friday' => 'jumat', 'Friday' => 'jumat',
                'saturday' => 'sabtu', 'Saturday' => 'sabtu',
            ];
            $mappedDay = $dayMap[strtolower($rawDay)] ?? '';

            // Check schedule conflicts inside transaction (after lock obtained)
            $scheduleConflict = false;
            if ($mappedDay !== '') {
                $scheduleConflict = Schedule::where('room_id', $room->id)
                    ->where('day', $mappedDay)
                    ->where('is_active', true)
                    ->whereDate('effective_start_date', '<=', $data['reservation_date'])
                    ->whereDate('effective_end_date', '>=', $data['reservation_date'])
                    ->whereRaw('? < end_time AND ? > start_time', [$data['start_time'], $data['end_time']])
                    ->exists();
            }

            if ($scheduleConflict) {
                DB::rollBack();

                return back()
                    ->withErrors(['time' => 'Ruangan sedang tidak tersedia pada waktu yang dipilih. Terdapat jadwal kuliah yang bertabrakan.'])
                    ->withInput();
            }

            // Check existing reservations inside transaction
            $existing = Reservation::where('room_id', $room->id)
                ->whereDate('reservation_date', $data['reservation_date'])
                ->whereNotIn('status', ['cancelled', 'expired', 'rejected'])
                ->whereRaw('? < end_time AND ? > start_time', [$data['start_time'], $data['end_time']])
                ->exists();

            if ($existing) {
                DB::rollBack();

                return back()
                    ->withErrors(['time' => 'Ruangan sedang tidak tersedia pada waktu yang dipilih. Mungkin terdapat jadwal kuliah atau reservasi lain yang bertabrakan.'])
                    ->withInput();
            }

            $reservation = Reservation::create([
                'user_id' => auth()->id(),
                'room_id' => $data['room_id'],
                'reservation_date' => $data['reservation_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'purpose' => $data['purpose'],
                'lecturer_name' => $data['lecturer_name'] ?? null,
                'participant_count' => $data['participant_count'],
                'status' => 'pending',
            ]);

            // NEEDS CONFIRMATION: Default pending expiry duration is 7 days until campus administrative policy confirmed
            $reservation->expire_at = Carbon::now()->addDays(7);
            $reservation->save();

            $this->logAction($reservation, 'created', null, [
                'user_id' => auth()->id(),
                'room_id' => $data['room_id'],
                'status' => 'pending',
            ], 'Pengajuan reservasi baru');

            DB::afterCommit(function () use ($reservation, $room, $carbonDate) {
                // Notifikasi ke pemohon
                auth()->user()?->notify(new ReservationNotification(
                    reservation: $reservation,
                    actionType: 'created',
                    title: 'Pengajuan Reservasi Berhasil',
                    message: "Pengajuan reservasi ruangan {$room->name} pada {$carbonDate->format('d M Y')} berhasil dikirim dan menunggu persetujuan.",
                    actorName: auth()->user()?->name,
                ));

                // Notifikasi ke reviewer berwenang (global admin + petugas lab
                // yang ditugaskan pada ruangan tersebut).
                $reviewers = User::query()
                    ->active()
                    ->reviewersForRoom($room)
                    ->get();

                foreach ($reviewers as $reviewer) {
                    if ($reviewer->id !== auth()->id()) {
                        $reviewer->notify(new ReservationNotification(
                            reservation: $reservation,
                            actionType: 'created',
                            title: 'Pengajuan Reservasi Baru',
                            message: "Pengajuan reservasi baru untuk ruangan {$room->name} oleh ".auth()->user()?->name.'.',
                            actorName: auth()->user()?->name,
                        ));
                    }
                }
            });

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withErrors(['general' => 'Terjadi kesalahan pada sistem. Silakan coba lagi.'])
                ->withInput();
        }

        return redirect()->route('reservations.index')
            ->with('success', 'Reservasi berhasil diajukan.');
    }

    /**
     * Nama dosen pengajar yang terjadwal di ruangan pada tanggal yang dipilih.
     * Dipakai form reservasi untuk menampilkan info jadwal saat user memilih ruangan/tanggal.
     */
    public function roomLecturers(): JsonResponse
    {
        $roomId = (int) request('room_id', 0);
        $date = (string) request('date', '');

        if (! $roomId || ! $date) {
            return response()->json(['lecturers' => [], 'schedules' => []]);
        }

        $parts = explode('-', $date);
        if (count($parts) !== 3 || ! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return response()->json(['lecturers' => [], 'schedules' => []]);
        }

        $schedules = Reservation::daySchedulesFor($roomId, $date);
        $lecturers = $schedules->pluck('lecturer')->unique()->values()->all();

        return response()->json(['lecturers' => $lecturers, 'schedules' => $schedules->all()]);
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['user', 'room.building', 'logs.actor']);
        abort_if(! auth()->user()?->can('view', $reservation), 403);

        return view('reservations.show', compact('reservation'));
    }

    public function edit(Reservation $reservation): View
    {
        abort_if(! auth()->user()?->can('update', $reservation), 403);
        $rooms = Room::active()->orderBy('name')->get();

        return view('reservations.edit', compact('reservation', 'rooms'));
    }

    /**
     * Approve / reject / cancel reservation with transaction and audit log.
     */
    public function update(UpdateReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $reservation), 403);

        $action = $request->input('status');

        // Reservasi yang sudah expired, ditolak, atau dibatalkan tidak dapat diproses lagi
        if (in_array($reservation->status, ['expired', 'rejected', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'Reservasi yang sudah berstatus '.$reservation->status.' tidak dapat diubah lagi.']);
        }

        // Approve/reject hanya untuk admin global atau petugas lab yang
        // berwenang; pemilik tetap boleh membatalkan reservasinya sendiri.
        if ($action !== 'cancelled' && ! auth()->user()->can('approve', $reservation)) {
            abort(403, 'Anda hanya diizinkan untuk membatalkan reservasi.');
        }

        if ($reservation->status === 'approved' && $action !== 'cancelled') {
            return back()->withErrors(['status' => 'Reservasi yang sudah disetujui hanya dapat dibatalkan.']);
        }

        $before = $reservation->fresh()->toArray();

        DB::beginTransaction();
        try {
            if ($action === 'cancelled') {
                $reservation->status = 'cancelled';
                $reservation->rejection_reason = null;
                $reservation->save();
                $note = 'Reservasi dibatalkan oleh '.auth()->user()->name;
            } elseif ($action === 'rejected') {
                $data = $request->validated();
                $reservation->status = 'rejected';
                $reservation->rejection_reason = $data['rejection_reason'];
                $reservation->save();
                $note = 'Reservasi ditolak: '.$data['rejection_reason'];
            } elseif ($action === 'approved') {
                $reservation->status = 'approved';
                $reservation->rejection_reason = null;
                $reservation->save();
                $note = 'Reservasi disetujui oleh '.auth()->user()->name;
            } else {
                DB::rollBack();

                return back()->withErrors(['status' => 'Aksi tidak valid.']);
            }

            $after = $reservation->fresh()->toArray();
            $this->logAction($reservation, $action, $before, $after, $note);

            DB::afterCommit(function () use ($reservation, $action) {
                $applicant = $reservation->user;
                $actor = auth()->user();

                if ($action === 'approved' && $applicant && $applicant->id !== $actor->id) {
                    $applicant->notify(new ReservationNotification(
                        reservation: $reservation,
                        actionType: 'approved',
                        title: 'Reservasi Disetujui',
                        message: "Pengajuan reservasi ruangan {$reservation->room?->name} pada {$reservation->reservation_date?->format('d M Y')} telah disetujui.",
                        actorName: $actor->name,
                    ));
                } elseif ($action === 'rejected' && $applicant && $applicant->id !== $actor->id) {
                    $applicant->notify(new ReservationNotification(
                        reservation: $reservation,
                        actionType: 'rejected',
                        title: 'Reservasi Ditolak',
                        message: "Pengajuan reservasi ruangan {$reservation->room?->name} pada {$reservation->reservation_date?->format('d M Y')} ditolak. Alasan: {$reservation->rejection_reason}",
                        actorName: $actor->name,
                    ));
                } elseif ($action === 'cancelled') {
                    // Jika dibatalkan oleh pemohon, beri tahu staf berwenang.
                    // Reviewer yang juga aktor tidak boleh menerima notifikasi
                    // atas aksinya sendiri.
                    if ($actor->id === $reservation->user_id) {
                        $room = $reservation->room;
                        $reviewers = $room
                            ? User::query()->active()->reviewersForRoom($room)->get()
                            : collect();
                        foreach ($reviewers as $reviewer) {
                            if ($reviewer->id === $actor->id) {
                                continue;
                            }

                            $reviewer->notify(new ReservationNotification(
                                reservation: $reservation,
                                actionType: 'cancelled',
                                title: 'Reservasi Dibatalkan',
                                message: "Reservasi ruangan {$reservation->room?->name} pada {$reservation->reservation_date?->format('d M Y')} telah dibatalkan oleh pemohon ({$actor->name}).",
                                actorName: $actor->name,
                            ));
                        }
                    } elseif ($applicant && $applicant->id !== $actor->id) {
                        // Jika dibatalkan oleh admin/staf, beri tahu pemohon
                        $applicant->notify(new ReservationNotification(
                            reservation: $reservation,
                            actionType: 'cancelled',
                            title: 'Reservasi Dibatalkan',
                            message: "Reservasi ruangan {$reservation->room?->name} pada {$reservation->reservation_date?->format('d M Y')} telah dibatalkan oleh pengelola ({$actor->name}).",
                            actorName: $actor->name,
                        ));
                    }
                }
            });

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['general' => 'Gagal memperbarui reservasi. Silakan coba lagi.']);
        }

        return redirect()->route('reservations.index')
            ->with('success', 'Status reservasi berhasil diperbarui.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        abort_if(! auth()->user()?->can('delete', $reservation), 403);
        $reservation->delete();

        return redirect()->route('reservations.index')
            ->with('success', 'Reservasi berhasil dihapus.');
    }

    private function logAction(Reservation $reservation, string $action, ?array $before, array $after, string $note): void
    {
        ReservationLog::create([
            'reservation_id' => $reservation->id,
            'actor_id' => auth()->id(),
            'action' => $action,
            'status_before' => $before['status'] ?? null,
            'status_after' => $after['status'] ?? $reservation->status,
            'snapshot_before' => $before,
            'snapshot_after' => $after,
            'note' => $note,
        ]);
    }
}
