<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $requestedView = $request->query('view', 'month');
        $view = is_string($requestedView) && in_array($requestedView, ['month', 'day', 'week'], true)
            ? $requestedView
            : 'month';
        $roomId = $this->parseQueryInteger($request->query('room'));
        $buildingId = $this->parseQueryInteger($request->query('building'));

        // Determine month range based on view type. Query values are
        // untrusted: invalid years/months must fall back instead of throwing
        // while parsing `YYYY-MM-01`.
        $year = $this->parseQueryInteger($request->query('year'))
            ?? now()->year;
        $month = $this->parseQueryInteger($request->query('month'))
            ?? now()->month;

        if ($year < 1 || $year > 9999) {
            $year = now()->year;
        }
        if ($month < 1 || $month > 12) {
            $month = now()->month;
        }

        // Support the legacy `date=YYYY-MM` month filter used by the view
        // navigation, so month navigation does not silently fall back to
        // the current month. Invalid values are ignored.
        $dateParam = $request->query('date');
        if (is_string($dateParam) && preg_match('/^(\d{4})-(\d{2})$/', $dateParam, $m) === 1) {
            $parsedYear = (int) $m[1];
            $parsedMonth = (int) $m[2];

            if ($parsedYear >= 1 && $parsedYear <= 9999 && $parsedMonth >= 1 && $parsedMonth <= 12) {
                $year = $parsedYear;
                $month = $parsedMonth;
            }
        }

        if ($view === 'day') {
            $date = $this->parseCalendarDate($request->query('date'))
                ?? now()->startOfDay();

            return $this->showDay($date->format('Y-m-d'), $roomId, $buildingId);
        }

        if ($view === 'week') {
            $startDate = $this->parseCalendarDate($request->query('start'))
                ?? now()->startOfWeek();

            return $this->showWeek($startDate->format('Y-m-d'), $roomId, $buildingId);
        }

        return $this->showMonth($year, $month, $roomId, $buildingId, $view, $request->query('selected'));
    }

    private function showMonth(
        int $year,
        int $month,
        ?int $roomId,
        ?int $buildingId,
        string $view,
        mixed $selected = null,
    ): View {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $firstDay = $monthStart->format('Y-m-d');
        $nextMonthStart = $monthStart->copy()->addMonthNoOverflow()->format('Y-m-d');

        $query = Room::active()->with(['building' => fn ($q) => $q->select('id', 'name')]);
        if ($buildingId) {
            $query->where('building_id', $buildingId);
        }
        if ($roomId) {
            $query->where('id', $roomId);
        }
        $rooms = $query->orderBy('name')->get();

        // Half-open range: SQLite stores date casts as `Y-m-d 00:00:00`, so
        // an inclusive `<= lastDay` comparison drops the final day. The same
        // range is valid for MySQL DATE columns.
        $schedules = Schedule::where('is_active', true)
            ->where('effective_start_date', '<', $nextMonthStart)
            ->where('effective_end_date', '>=', $firstDay)
            ->get();

        // Eager-load the reservation owner: the selected-day panel reuses
        // the day view, which renders `$reservation->user->name` per card.
        $reservations = $this->calendarReservations()
            ->where('reservation_date', '>=', $firstDay)
            ->where('reservation_date', '<', $nextMonthStart)
            ->with('user:id,name')
            ->get();

        $holidays = Holiday::where('date', '>=', $firstDay)
            ->where('date', '<', $nextMonthStart)
            ->get();

        $buildings = $this->getBuildingsForFilter();

        $monthWeeks = $this->generateMonthWeeks($year, $month);
        $monthDates = $this->flattenMonthWeeks($monthWeeks);
        $showQuickReserve = $this->shouldShowQuickReserve();
        $holidayDates = $this->holidayDateKeys($holidays);
        $quickReserveMonthAnchor = $this->firstAvailableQuickReserveDate($monthDates, $holidayDates);

        // `selected=YYYY-MM-DD` only wins when it falls inside the displayed
        // month; otherwise the legacy anchor (first available date) stays the
        // default, so past months keep the "Tidak ada tanggal tersedia" state.
        $selectedDate = $this->resolveSelectedDate(
            $selected,
            $quickReserveMonthAnchor['date'],
            $firstDay,
            $nextMonthStart,
        );

        $quickReserveDay = $selectedDate !== null
            ? $this->quickReserveDateStatus($selectedDate, $holidayDates)
            : $quickReserveMonthAnchor;

        $holiday = $selectedDate !== null
            ? $holidays->first(
                fn (Holiday $item) => $item->date !== null
                    && $item->date !== ''
                    && Carbon::parse($item->date)->format('Y-m-d') === $selectedDate
            )
            : null;

        $selectedSchedules = $selectedDate !== null
            ? $this->filterSchedulesForDate($schedules, $selectedDate, $rooms)
            : new Collection;

        $selectedReservations = $selectedDate !== null
            ? $this->filterReservationsForDate($reservations, $selectedDate)
            : new Collection;

        $monthDayMeta = $this->buildMonthDayMeta($monthWeeks, $rooms, $schedules, $reservations, $holidays);

        Carbon::setLocale('id');

        return view('calendar.index', [
            'days' => $monthDates,
            'monthWeeks' => $monthWeeks,
            'monthDayMeta' => $monthDayMeta,
            'selectedDate' => $selectedDate,
            'holiday' => $holiday,
            'selectedSchedules' => $selectedSchedules,
            'selectedReservations' => $selectedReservations,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'reservations' => $reservations,
            'holidays' => $holidays,
            'buildings' => $buildings,
            'year' => $year,
            'month' => $month,
            'roomId' => $roomId,
            'buildingId' => $buildingId,
            'view' => $view,
            'showQuickReserve' => $showQuickReserve,
            'quickReserveMonthAnchor' => $quickReserveMonthAnchor,
            'quickReserveDay' => $quickReserveDay,
        ]);
    }

    private function showDay(string $date, ?int $roomId, ?int $buildingId): View
    {
        $day = $this->parseCalendarDate($date) ?? now()->startOfDay();
        $date = $day->format('Y-m-d');
        $nextDay = $day->copy()->addDay()->format('Y-m-d');

        $rooms = $this->getFilteredRooms($roomId, $buildingId);
        $schedules = $this->getSchedulesForDate($date);
        $reservations = $this->calendarReservations()
            ->where('reservation_date', '>=', $date)
            ->where('reservation_date', '<', $nextDay)
            ->with('user')
            ->get();
        $holiday = Holiday::where('date', '>=', $date)
            ->where('date', '<', $nextDay)
            ->first();

        Carbon::setLocale('id');

        $buildings = $this->getBuildingsForFilter();
        $showQuickReserve = $this->shouldShowQuickReserve();
        $quickReserveDay = $this->quickReserveDateStatus(
            $date,
            $this->holidayDateKeys($holiday !== null ? new Collection([$holiday]) : new Collection)
        );

        return view('calendar.index', [
            'date' => $date,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'reservations' => $reservations,
            'holiday' => $holiday,
            'buildings' => $buildings,
            'roomId' => $roomId,
            'buildingId' => $buildingId,
            'view' => 'day',
            'showQuickReserve' => $showQuickReserve,
            'quickReserveDay' => $quickReserveDay,
        ]);
    }

    private function showWeek(string $startDate, ?int $roomId, ?int $buildingId): View
    {
        $rooms = $this->getFilteredRooms($roomId, $buildingId);
        $weekStart = $this->parseCalendarDate($startDate) ?? now()->startOfWeek();
        $dates = $this->getWeekDates($weekStart->format('Y-m-d'));
        $schedules = $this->getSchedulesForDateRange($dates);

        // Half-open range (same index-friendly pattern as showMonth):
        // `whereIn`/`whereBetween` on Y-m-d strings fail to match values
        // stored as `Y-m-d 00:00:00` under the `date` cast on SQLite.
        $rangeStart = $dates[0];
        $rangeEndExclusive = Carbon::createFromFormat('Y-m-d', $dates[6])
            ->addDay()
            ->format('Y-m-d');

        $reservations = $this->calendarReservations()
            ->where('reservation_date', '>=', $rangeStart)
            ->where('reservation_date', '<', $rangeEndExclusive)
            ->get();
        $holidays = Holiday::where('date', '>=', $rangeStart)
            ->where('date', '<', $rangeEndExclusive)
            ->get();

        Carbon::setLocale('id');

        $buildings = $this->getBuildingsForFilter();
        $showQuickReserve = $this->shouldShowQuickReserve();
        $holidayDates = $this->holidayDateKeys($holidays);
        $quickReserveDates = [];

        foreach ($dates as $date) {
            $quickReserveDates[$date] = $this->quickReserveDateStatus($date, $holidayDates);
        }

        $quickReserveWeekAnchor = $this->firstAvailableQuickReserveDate($dates, $holidayDates);

        return view('calendar.index', [
            'dates' => $dates,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'reservations' => $reservations,
            'holidays' => $holidays,
            'buildings' => $buildings,
            'roomId' => $roomId,
            'buildingId' => $buildingId,
            'view' => 'week',
            'showQuickReserve' => $showQuickReserve,
            'quickReserveDates' => $quickReserveDates,
            'quickReserveWeekAnchor' => $quickReserveWeekAnchor,
        ]);
    }

    /**
     * Reservations visible on the calendar (plan §3.10): `approved` is
     * visible to every authenticated role; `pending` is scoped — global
     * admin all, lab officer assigned labs only, dosen/mahasiswa own only.
     */
    private function calendarReservations(): Builder
    {
        $user = auth()->user();

        return Reservation::query()
            ->whereIn('status', ['pending', 'approved'])
            ->where(function (Builder $query) use ($user): void {
                $query->where('status', 'approved');

                if ($user === null) {
                    return;
                }

                if ($user->isGlobalAdmin()) {
                    $query->orWhere('status', 'pending');
                } elseif ($user->isLabOfficer()) {
                    $query->orWhere(function (Builder $q) use ($user): void {
                        $q->where('status', 'pending')
                            ->whereIn('room_id', $user->assignedLabIds());
                    });
                } else {
                    $query->orWhere(function (Builder $q) use ($user): void {
                        $q->where('status', 'pending')
                            ->where('user_id', $user->id);
                    });
                }
            });
    }

    private function getFilteredRooms(?int $roomId, ?int $buildingId)
    {
        $query = Room::active()->with('building:id,name');
        if ($buildingId) {
            $query->where('building_id', $buildingId);
        }
        if ($roomId) {
            $query->where('id', $roomId);
        }

        return $query->orderBy('name')->get();
    }

    private function getSchedulesForDate(string $date): Collection
    {
        $day = $this->parseCalendarDate($date);
        $mappedDay = $day !== null ? $this->mapDayName($date) : '';

        if ($day === null || $mappedDay === '') {
            return collect();
        }

        $nextDay = $day->copy()->addDay()->format('Y-m-d');

        return Schedule::where('day', $mappedDay)
            ->where('is_active', true)
            ->where('effective_start_date', '<', $nextDay)
            ->where('effective_end_date', '>=', $day->format('Y-m-d'))
            ->get();
    }

    private function getSchedulesForDateRange(array $dates): Collection
    {
        $days = collect($dates)
            ->map(fn ($date) => $this->mapDayName($date))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($days === []) {
            return collect();
        }

        $rangeStart = min($dates);
        $rangeEndExclusive = Carbon::createFromFormat('Y-m-d', max($dates))
            ->addDay()
            ->format('Y-m-d');

        // Gabungan 7 query per-tanggal menjadi 1 query range. Ekuivalen:
        // jadwal masuk hasil ⟺ rentang efektifnya overlap minggu ini
        // (start < hari-setelah-akhir && end >= awal) && day salah satu hari
        // minggu; view (calendar/week) memfilter ulang per sel tanggal,
        // sehingga tampilan tetap identik dengan union query per-tanggal.
        return Schedule::whereIn('day', $days)
            ->where('is_active', true)
            ->where('effective_start_date', '<', $rangeEndExclusive)
            ->where('effective_end_date', '>=', $rangeStart)
            ->get();
    }

    /**
     * Petakan tanggal ke nama hari (Indonesian/English).
     * Mengembalikan '' bila hari tersebut tidak dipetakan (mis. minggu).
     */
    private function mapDayName(string $date): string
    {
        $carbonDate = $this->parseCalendarDate($date);

        if ($carbonDate === null) {
            return '';
        }

        $rawDay = $carbonDate->isoFormat('dddd');
        $dayMap = [
            'senin' => 'senin', 'Senin' => 'senin',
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

        return $dayMap[strtolower($rawDay)] ?? '';
    }

    /**
     * Daftar gedung untuk dropdown filter (semua view kalender).
     *
     * 2 query tetap (pluck + whereIn) menggantikan 1 + B query
     * (Building::find per id). Urutan dropdown dipertahankan sesuai
     * urutan pluck sehingga tampilan tidak berubah.
     */
    private function getBuildingsForFilter(): Collection
    {
        $ids = Room::select('building_id')->distinct()->pluck('building_id')->filter();

        return Building::whereIn('id', $ids)->get()
            ->sortBy(fn (Building $building) => $ids->search($building->id))
            ->values();
    }

    private function parseQueryInteger(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        if (preg_match('/^\d+$/', (string) $value) !== 1) {
            return null;
        }

        return (int) $value;
    }

    private function shouldShowQuickReserve(): bool
    {
        return auth()->user()?->isMahasiswa ?? false;
    }

    /**
     * @return array<int, string>
     */
    private function holidayDateKeys(Collection $holidays): array
    {
        return $holidays
            ->map(function (Holiday $holiday): ?string {
                $date = $holiday->date;

                if ($date === null || $date === '') {
                    return null;
                }

                return Carbon::parse($date)->format('Y-m-d');
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $holidayDates
     * @return array{date: string|null, enabled: bool, disabled_reason: string|null}
     */
    private function quickReserveDateStatus(string $date, array $holidayDates): array
    {
        $parsedDate = $this->parseCalendarDate($date);

        if ($parsedDate === null) {
            return $this->disabledQuickReserveStatus('Tidak ada tanggal tersedia');
        }

        if ($parsedDate->lt(Carbon::today())) {
            return $this->disabledQuickReserveStatus('Tanggal sudah lewat');
        }

        if (in_array($parsedDate->format('Y-m-d'), $holidayDates, true)) {
            return $this->disabledQuickReserveStatus('Hari libur kampus');
        }

        return [
            'date' => $parsedDate->format('Y-m-d'),
            'enabled' => true,
            'disabled_reason' => null,
        ];
    }

    /**
     * @param  array<int, string|null>  $dates
     * @param  array<int, string>  $holidayDates
     * @return array{date: string|null, enabled: bool, disabled_reason: string|null}
     */
    private function firstAvailableQuickReserveDate(array $dates, array $holidayDates): array
    {
        foreach ($dates as $date) {
            if (! is_string($date)) {
                continue;
            }

            $status = $this->quickReserveDateStatus($date, $holidayDates);

            if ($status['enabled']) {
                return $status;
            }
        }

        return $this->disabledQuickReserveStatus('Tidak ada tanggal tersedia');
    }

    /**
     * @return array{date: string|null, enabled: bool, disabled_reason: string|null}
     */
    private function disabledQuickReserveStatus(string $reason): array
    {
        return [
            'date' => null,
            'enabled' => false,
            'disabled_reason' => $reason,
        ];
    }

    /**
     * Parse an untrusted `YYYY-MM-DD` query value. `checkdate()` prevents
     * Carbon from silently overflowing invalid dates such as 2026-02-30.
     */
    private function parseCalendarDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return Carbon::createFromDate($year, $month, $day)->startOfDay();
    }

    /**
     * Monday-first month grid: each row is a week (Senin–Minggu) with 7
     * cells; `null` marks padding cells outside the month.
     *
     * @return array<int, array<int, string|null>>
     */
    private function generateMonthWeeks(int $year, int $month): array
    {
        $firstDay = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $leadingBlanks = $firstDay->dayOfWeekIso - 1; // Monday = 0 ... Sunday = 6

        $cells = array_fill(0, $leadingBlanks, null);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $cells[] = Carbon::createFromDate($year, $month, $day)->format('Y-m-d');
        }

        $trailingBlanks = (7 - count($cells) % 7) % 7;

        for ($i = 0; $i < $trailingBlanks; $i++) {
            $cells[] = null;
        }

        return array_chunk($cells, 7);
    }

    /**
     * @param  array<int, array<int, string|null>>  $monthWeeks
     * @return array<int, string>
     */
    private function flattenMonthWeeks(array $monthWeeks): array
    {
        $dates = [];

        foreach ($monthWeeks as $week) {
            foreach ($week as $date) {
                if (is_string($date)) {
                    $dates[] = $date;
                }
            }
        }

        return $dates;
    }

    /**
     * Resolve `selected=YYYY-MM-DD` to a date inside the displayed month.
     * Invalid or out-of-month values fall back to the deterministic anchor
     * (first available quick-reserve date, or null when none exists).
     */
    private function resolveSelectedDate(mixed $selected, ?string $fallbackDate, string $firstDay, string $nextMonthStart): ?string
    {
        $parsedDate = $this->parseCalendarDate($selected);

        if ($parsedDate !== null) {
            $candidate = $parsedDate->format('Y-m-d');

            if ($candidate >= $firstDay && $candidate < $nextMonthStart) {
                return $candidate;
            }
        }

        return $fallbackDate;
    }

    /**
     * Schedules shown on the selected-day panel: day-of-week matches the
     * selected date, the effective range covers that exact date, and the
     * room belongs to the active filter set.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @param  Collection<int, Room>  $rooms
     * @return Collection<int, Schedule>
     */
    private function filterSchedulesForDate(Collection $schedules, string $date, Collection $rooms): Collection
    {
        $carbonDate = $this->parseCalendarDate($date);
        $mappedDay = $carbonDate !== null ? $this->mapDayName($date) : '';

        if ($carbonDate === null || $mappedDay === '') {
            return new Collection;
        }

        $roomIds = array_flip($rooms->pluck('id')->all());

        return $schedules
            ->filter(fn (Schedule $schedule) => $schedule->day === $mappedDay
                && isset($roomIds[$schedule->room_id])
                && $this->scheduleCoversDate($schedule, $carbonDate))
            ->values();
    }

    /**
     * @param  Collection<int, Reservation>  $reservations
     * @return Collection<int, Reservation>
     */
    private function filterReservationsForDate(Collection $reservations, string $date): Collection
    {
        return $reservations
            ->filter(fn (Reservation $reservation) => $reservation->reservation_date?->format('Y-m-d') === $date)
            ->values();
    }

    private function scheduleCoversDate(Schedule $schedule, Carbon $date): bool
    {
        $dateString = $date->format('Y-m-d');
        $start = $schedule->effective_start_date?->format('Y-m-d');
        $end = $schedule->effective_end_date?->format('Y-m-d');

        return $start !== null && $end !== null && $start <= $dateString && $end >= $dateString;
    }

    /**
     * Per-date availability aggregates computed in-memory from the single
     * month-range dataset (no per-date queries). Reservation counts inherit
     * the role scoping of `calendarReservations()`; `free_rooms` counts
     * filtered rooms with no schedule and no visible reservation on that
     * date (slot-based occupancy — never a "busy all day" flag).
     *
     * @param  array<int, array<int, string|null>>  $monthWeeks
     * @param  Collection<int, Room>  $rooms
     * @param  Collection<int, Schedule>  $schedules
     * @param  Collection<int, Reservation>  $reservations
     * @param  Collection<int, Holiday>  $holidays
     * @return array<string, array{holiday: string|null, is_today: bool, is_past: bool, schedules: int, pending: int, approved: int, free_rooms: int, total_rooms: int}>
     */
    private function buildMonthDayMeta(array $monthWeeks, Collection $rooms, Collection $schedules, Collection $reservations, Collection $holidays): array
    {
        $today = Carbon::today()->format('Y-m-d');
        $roomIds = array_flip($rooms->pluck('id')->all());

        $schedulesByDay = $schedules
            ->filter(fn (Schedule $schedule) => isset($roomIds[$schedule->room_id]) && is_string($schedule->day))
            ->groupBy('day');

        $reservationsByDate = $reservations
            ->filter(fn (Reservation $reservation) => isset($roomIds[$reservation->room_id]) && $reservation->reservation_date !== null)
            ->groupBy(fn (Reservation $reservation) => $reservation->reservation_date->format('Y-m-d'));

        $holidayNames = [];

        foreach ($holidays as $holiday) {
            if ($holiday->date !== null && $holiday->date !== '') {
                $holidayNames[Carbon::parse($holiday->date)->format('Y-m-d')] = $holiday->name;
            }
        }

        $meta = [];

        foreach ($this->flattenMonthWeeks($monthWeeks) as $date) {
            $carbonDate = Carbon::parse($date);
            $mappedDay = $this->mapDayName($date);

            $schedulesForDate = $mappedDay !== ''
                ? ($schedulesByDay->get($mappedDay) ?? new Collection)
                    ->filter(fn (Schedule $schedule) => $this->scheduleCoversDate($schedule, $carbonDate))
                : new Collection;

            $reservationsForDate = $reservationsByDate->get($date) ?? new Collection;

            $busyRoomIds = [];

            foreach ($schedulesForDate as $schedule) {
                $busyRoomIds[$schedule->room_id] = true;
            }

            foreach ($reservationsForDate as $reservation) {
                $busyRoomIds[$reservation->room_id] = true;
            }

            $meta[$date] = [
                'holiday' => $holidayNames[$date] ?? null,
                'is_today' => $date === $today,
                'is_past' => $date < $today,
                'schedules' => $schedulesForDate->count(),
                'pending' => $reservationsForDate->where('status', 'pending')->count(),
                'approved' => $reservationsForDate->where('status', 'approved')->count(),
                'free_rooms' => max(0, count($roomIds) - count($busyRoomIds)),
                'total_rooms' => count($roomIds),
            ];
        }

        return $meta;
    }

    private function getWeekDates(string $startDate): array
    {
        $dates = [];
        $base = $this->parseCalendarDate($startDate) ?? now()->startOfDay();
        for ($i = 0; $i < 7; $i++) {
            $dates[] = $base->copy()->addDays($i)->format('Y-m-d');
        }

        return $dates;
    }
}
