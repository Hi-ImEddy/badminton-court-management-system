<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\CourtOperatingHour;
use App\Models\GlobalOperatingHour;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Booking::class);

        return Inertia::render('Calendar/Index', [
            'courts' => Court::where('is_active', true)->orderBy('sort_order')->get(),
            'initialDate' => request('date') ?: now()->toDateString(),
        ]);
    }

    public function operatingHours(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $dayOfWeek = $date->dayOfWeek; // 0 (Sun) to 6 (Sat)

        // Get all active courts
        $courtIds = Court::where('is_active', true)->pluck('id');

        // 1. Get court-specific hours for this day
        $courtHours = CourtOperatingHour::whereIn('court_id', $courtIds)
            ->where('is_active', true)
            ->whereJsonContains('days_of_week', $dayOfWeek)
            ->get();

        // 2. Get global hours for this day
        $globalHours = GlobalOperatingHour::where('is_active', true)
            ->whereJsonContains('days_of_week', $dayOfWeek)
            ->get();

        // If no specific hours for some courts, they might fall back to global
        // For bounding the calendar, we just need the absolute min/max across everything active
        $allHours = $courtHours->concat($globalHours);

        if ($allHours->isEmpty()) {
            return response()->json([
                'start' => 5,
                'end' => 23,
            ]);
        }

        $minStart = $allHours->min('start_time');
        $maxEnd = $allHours->max('end_time');

        // Convert "HH:mm:ss" or "HH:mm" to integer hour (floor for start, ceil for end)
        $startHour = (int) explode(':', $minStart)[0];
        $endHour = (int) explode(':', $maxEnd)[0];
        
        // If end_time is something like 22:30, we should show up to 23:00
        $endMinutes = (int) (explode(':', $maxEnd)[1] ?? 0);
        if ($endMinutes > 0) {
            $endHour += 1;
        }

        return response()->json([
            'start' => max(0, $startHour),
            'end' => min(24, $endHour),
        ]);
    }

    public function events(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $start = $request->query('start');
        $end = $request->query('end');

        $bookings = Booking::with(['customer', 'court'])
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($start, $end) {
                $q->where('start_time', '<', $end)
                    ->where('end_time', '>', $start);
            })
            ->get();

        // Transform for FullCalendar or similar frontend lib
        $events = $bookings->map(function ($booking) {
            return [
                'id' => $booking->id,
                'resourceId' => $booking->court_id,
                'title' => $booking->customer->name,
                'start' => $booking->start_time->toIso8601String(),
                'end' => $booking->end_time->toIso8601String(),
                'status' => $booking->status,
                'backgroundColor' => $this->getStatusColor($booking->status),
                'extendedProps' => [
                    'status' => $booking->status,
                    'customer_phone' => $booking->customer->phone,
                ]
            ];
        });

        return response()->json($events);
    }

    public function closures(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $start = $request->query('start');
        $end = $request->query('end');

        $closures = CourtClosure::where(function ($q) use ($start, $end) {
                $q->where('start_time', '<', $end)
                  ->where('end_time', '>', $start);
            })
            ->get();

        $items = $closures->map(function ($closure) {
            return [
                'id' => $closure->id,
                'resourceId' => $closure->court_id,
                'start' => $closure->start_time->toIso8601String(),
                'end' => $closure->end_time->toIso8601String(),
                'reason' => $closure->reason,
            ];
        });

        return response()->json($items);
    }

    public function dailySummary(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $startDate = Carbon::parse($request->query('start', now()->toDateString()))->startOfDay();
        $endDate = Carbon::parse($request->query('end', now()->toDateString()))->endOfDay();

        $bookings = Booking::where('status', '!=', 'cancelled')
            ->where('start_time', '<=', $endDate)
            ->where('end_time', '>=', $startDate)
            ->get(['id', 'start_time', 'end_time']);

        $closures = CourtClosure::where('start_time', '<=', $endDate)
            ->where('end_time', '>=', $startDate)
            ->get(['id', 'start_time', 'end_time']);

        $summary = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $key = $date->toDateString();
            $summary[$key] = [
                'date' => $key,
                'bookings' => 0,
                'closures' => 0,
            ];
        }

        foreach ($bookings as $b) {
            $d = Carbon::parse($b->start_time)->toDateString();
            if (isset($summary[$d])) $summary[$d]['bookings']++;
        }
        foreach ($closures as $c) {
            $d = Carbon::parse($c->start_time)->toDateString();
            if (isset($summary[$d])) $summary[$d]['closures']++;
        }

        return response()->json(array_values($summary));
    }

    private function getStatusColor($status)
    {
        return match ($status) {
            'reserved' => '#3788d8',
            'checked_in' => '#10b981', // green
            'completed' => '#6b7280', // gray
            'cancelled' => '#ef4444', // red
            default => '#3788d8',
        };
    }
}
