<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    private const OCCUPIED_STATUSES = ['reserved', 'checked_in', 'playing'];

    public function index()
    {
        $this->authorize('viewAny', Booking::class);

        $kpis = $this->buildKpis();
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $revenueToday = Payment::whereBetween('paid_at', [$todayStart, $todayEnd])->sum('amount');

        $outstandingDebt = Invoice::whereIn('status', ['pending', 'partial'])->sum('debt_amount');

        $upcomingBookings = Booking::with(['customer', 'court'])
            ->where('status', '!=', 'cancelled')
            ->where('start_time', '>=', $now)
            ->orderBy('start_time')
            ->limit(8)
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'code' => $b->code,
                    'customer' => $b->customer?->name,
                    'court' => $b->court?->name,
                    'start_time' => $b->start_time?->toIso8601String(),
                    'end_time' => $b->end_time?->toIso8601String(),
                    'status' => $b->status,
                ];
            });

        $recentPayments = Payment::with(['invoice.customer'])
            ->orderByDesc('paid_at')
            ->limit(8)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'amount' => (float) $p->amount,
                    'method' => $p->method,
                    'paid_at' => $p->paid_at?->toIso8601String(),
                    'invoice_code' => $p->invoice?->code,
                    'customer' => $p->invoice?->customer?->name,
                ];
            });

        return Inertia::render('Dashboard', [
            'kpis' => array_merge($kpis, [
                'revenue_today' => (float) $revenueToday,
                'outstanding_debt' => (float) $outstandingDebt,
            ]),
            'upcomingBookings' => $upcomingBookings,
            'recentPayments' => $recentPayments,
        ]);
    }

    public function liveKpis()
    {
        $this->authorize('viewAny', Booking::class);

        return response()->json($this->buildKpis());
    }

    private function buildKpis(): array
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $activeCourtIds = Court::query()
            ->where('is_active', true)
            ->pluck('id');

        $totalCourts = $activeCourtIds->count();

        if ($totalCourts === 0) {
            return [
                'bookings_today' => 0,
                'occupied_now' => 0,
                'available_now' => 0,
                'total_courts' => 0,
                'occupancy_rate' => 0,
                'available_rate' => 0,
                'as_of' => $now->toIso8601String(),
            ];
        }

        $bookingsToday = Booking::query()
            ->whereIn('court_id', $activeCourtIds)
            ->whereIn('status', self::OCCUPIED_STATUSES)
            ->whereBetween('start_time', [$todayStart, $todayEnd])
            ->count();

        $occupiedNow = Booking::query()
            ->whereIn('court_id', $activeCourtIds)
            ->whereIn('status', self::OCCUPIED_STATUSES)
            ->where('start_time', '<=', $now)
            ->where('end_time', '>', $now)
            ->distinct('court_id')
            ->count('court_id');

        $availableNow = max(0, $totalCourts - $occupiedNow);

        $occupancyRate = (int) round(($occupiedNow / $totalCourts) * 100);
        $availableRate = (int) round(($availableNow / $totalCourts) * 100);

        return [
            'bookings_today' => $bookingsToday,
            'occupied_now' => $occupiedNow,
            'available_now' => $availableNow,
            'total_courts' => $totalCourts,
            'occupancy_rate' => $occupancyRate,
            'available_rate' => $availableRate,
            'as_of' => $now->toIso8601String(),
        ];
    }
}
