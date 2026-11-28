<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $view = $request->query('view', 'month');
        $roomId = $request->query('room');
        $buildingId = $request->query('building');

        // Determine month range based on view type
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);

        if ($view === 'day') {
            $date = $request->query('date', now()->format('Y-m-d'));

            return $this->showDay($date, $roomId, $buildingId);
        }

        if ($view === 'week') {
            $startDate = $request->query('start', now()->startOfWeek()->format('Y-m-d'));

            return $this->showWeek($startDate, $roomId, $buildingId);
        }

        return $this->showMonth($year, $month, $roomId, $buildingId, $view);
    }

    private function showMonth(int $year, int $month, ?int $roomId, ?int $buildingId, string $view): View
    {
        $firstDay = "$year-$month-01";
        $lastDay = Carbon::parse($firstDay)->endOfMonth()->format('Y-m-d');

        $query = Room::active()->with(['building' => fn ($q) => $q->select('id', 'name')]);
        if ($buildingId) {
            $query->where('building_id', $buildingId);
        }
        if ($roomId) {
            $query->where('id', $roomId);
        }
        $rooms = $query->orderBy('name')->get();

        // Fetch all relevant data for the month
        $schedules = Schedule::where('is_active', true)
            ->where('effective_start_date', '<=', $lastDay)
            ->where('effective_end_date', '>=', $firstDay)
            ->get();

        $reservations = Reservation::whereBetween('reservation_date', [$firstDay, $lastDay])
            ->whereIn('status', ['pending', 'approved'])
            ->get();

        $holidays = Holiday::whereBetween('date', [$firstDay, $lastDay])->get();

        $buildings = $this->getBuildingsForFilter();

        $days = $this->generateDays($year, $month);

        return view('calendar.index', compact(
            'days', 'rooms', 'schedules', 'reservations', 'holidays',
            'buildings', 'year', 'month', 'roomId', 'buildingId', 'view'
        ));
    }

    private function showDay(string $date, ?int $roomId, ?int $buildingId): View
    {
        $rooms = $this->getFilteredRooms($roomId, $buildingId);
        $schedules = $this->getSchedulesForDate($date);
        $reservations = Reservation::whereDate('reservation_date', $date)
            ->whereIn('status', ['pending', 'approved'])
            ->with('user')
            ->get();
        $holiday = Holiday::whereDate('date', $date)->first();

        Carbon::setLocale('id');

        $buildings = $this->getBuildingsForFilter();

        return view('calendar.index', [
            'date' => $date,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'reservations' => $reservations,
            'holiday' => $holiday,
            'buildings' => $buildings,
            'view' => 'day',
        ]);
    }

    private function showWeek(string $startDate, ?int $roomId, ?int $buildingId): View
    {
        $rooms = $this->getFilteredRooms($roomId, $buildingId);
        $dates = $this->getWeekDates($startDate);
        $schedules = $this->getSchedulesForDateRange($dates);
        $reservations = Reservation::whereIn('reservation_date', $dates)
            ->whereIn('status', ['pending', 'approved'])
            ->get();
        $holidays = Holiday::whereIn('date', $dates)->get();

        Carbon::setLocale('id');

        $buildings = $this->getBuildingsForFilter();

        return view('calendar.index', [
            'dates' => $dates,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'reservations' => $reservations,
            'holidays' => $holidays,
            'buildings' => $buildings,
            'view' => 'week',
        ]);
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
        $mappedDay = $this->mapDayName($date);
        if ($mappedDay === '') {
            return collect();
        }

        return Schedule::where('day', $mappedDay)
            ->where('is_active', true)
            ->where('effective_start_date', '<=', $date)
            ->where('effective_end_date', '>=', $date)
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

        // Gabungan 7 query per-tanggal menjadi 1 query range. Ekuivalen:
        // jadwal masuk hasil ⟺ rentang efektifnya overlap minggu ini
        // (start <= akhir && end >= awal) && day salah satu hari minggu;
        // view (calendar/week) memfilter ulang per sel tanggal, sehingga
        // tampilan tetap identik dengan union query per-tanggal.
        return Schedule::whereIn('day', $days)
            ->where('is_active', true)
            ->where('effective_start_date', '<=', max($dates))
            ->where('effective_end_date', '>=', min($dates))
            ->get();
    }

    /**
     * Petakan tanggal ke nama hari (Indonesian/English).
     * Mengembalikan '' bila hari tersebut tidak dipetakan (mis. minggu).
     */
    private function mapDayName(string $date): string
    {
        $carbonDate = Carbon::parse($date);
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

    private function generateDays(int $year, int $month): array
    {
        $days = [];
        $firstDay = Carbon::create($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startDayOfWeek = $firstDay->dayOfWeek; // 0=Sunday

        for ($i = 0; $i < $startDayOfWeek; $i++) {
            $days[] = null;
        }
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $days[] = Carbon::create($year, $month, $d)->format('Y-m-d');
        }

        return $days;
    }

    private function getWeekDates(string $startDate): array
    {
        $dates = [];
        $base = Carbon::parse($startDate);
        for ($i = 0; $i < 7; $i++) {
            $dates[] = $base->copy()->addDays($i)->format('Y-m-d');
        }

        return $dates;
    }
}
