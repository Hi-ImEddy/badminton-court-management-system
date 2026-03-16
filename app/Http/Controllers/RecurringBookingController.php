<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecurringBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RecurringBookingController extends Controller
{
    protected BookingService $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function store(StoreRecurringBookingRequest $request)
    {
        $this->authorize('create', Booking::class);

        $courtId = $request->court_id;
        $months = $request->months;
        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = $startDate->copy()->addMonths($months)->subDay()->endOfDay();
        $skipConflicts = (bool) ($request->skip_conflicts ?? true);

        $created = 0;
        $conflicts = [];

        foreach ($request->patterns as $pattern) {
            $dow = (int) $pattern['day_of_week'];
            $st = $pattern['start_time'];
            $et = $pattern['end_time'];

            $cursor = $startDate->copy();
            while ((int) $cursor->dayOfWeek !== $dow) {
                $cursor->addDay();
            }

            for ($d = $cursor->copy(); $d->lte($endDate); $d->addDays(7)) {
                $start = Carbon::parse($d->toDateString() . ' ' . $st . ':00');
                $end = Carbon::parse($d->toDateString() . ' ' . $et . ':00');

                try {
                    $this->bookingService->createBooking([
                        'court_id' => $courtId,
                        'customer_name' => $request->customer_name,
                        'customer_phone' => $request->customer_phone,
                        'start_time' => $start,
                        'end_time' => $end,
                        'note' => $request->note,
                        'deposit_amount' => $request->deposit_amount,
                    ]);
                    $created++;
                } catch (\Exception $e) {
                    if ($skipConflicts) {
                        $conflicts[] = [
                            'date' => $d->toDateString(),
                            'start' => $st,
                            'end' => $et,
                            'message' => $e->getMessage(),
                        ];
                        continue;
                    }
                    return response()->json([
                        'message' => $e->getMessage(),
                        'conflicts' => $conflicts,
                    ], 422);
                }
            }
        }

        return response()->json([
            'created' => $created,
            'conflicts' => $conflicts,
        ]);
    }
}
