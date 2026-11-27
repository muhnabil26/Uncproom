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

        $buildings = Room::select('building_id')->distinct()->pluck('building_id')
            ->map(fn ($id) => Building::find($id))
            ->filter();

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
            ->get();
        $holiday = Holiday::whereDate('date', $date)->first();

        Carbon::setLocale('id');

        $buildings = Room::select('building_id')->distinct()->pluck('building_id')
            ->map(fn ($id) => Building::find($id))
            ->filter();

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

        $buildings = Room::select('building_id')->distinct()->pluck('building_id')
            ->map(fn ($id) => Building::find($id))
            ->filter();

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
        // Handle both Indonesian (locale-aware) and English day names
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
        $mappedDay = $dayMap[strtolower($rawDay)] ?? '';
        if (! $mappedDay) {
            return collect();
        }

        return Schedule::where('day', $mappedDay)
            ->where('is_active', true)
            ->where('effective_start_date', '<=', $date)
            ->where('effective_end_date', '>=', $date)
            ->with('room:id,name,code')
            ->get();
    }

    private function getSchedulesForDateRange(array $dates): Collection
    {
        $result = collect();
        foreach ($dates as $date) {
            $result = $result->merge($this->getSchedulesForDate($date));
        }

        return $result->unique('id');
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
