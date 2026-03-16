<?php

namespace App\Http\Controllers;

use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function preview(Request $request, PricingService $pricingService)
    {
        $data = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'start_time' => ['required', 'date_format:Y-m-d H:i:s'],
            'end_time' => ['required', 'date_format:Y-m-d H:i:s'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d H:i:s', $data['start_time']);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $data['end_time']);

        $result = $pricingService->calculatePrice((int) $data['court_id'], $start, $end);

        return response()->json($result);
    }

    public function recurringPreview(Request $request, PricingService $pricingService)
    {
        $data = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'patterns' => ['required', 'array', 'min:1'],
            'patterns.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'patterns.*.start_time' => ['required', 'date_format:H:i'],
            'patterns.*.end_time' => ['required', 'date_format:H:i'],
        ]);

        $startDate = Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();
        $endDate = $startDate->copy()->addMonths($data['months'])->subDay()->endOfDay();

        $byDate = [];
        $totalAmount = 0.0;
        $occurrences = 0;

        foreach ($data['patterns'] as $pattern) {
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
                if ($end->lessThanOrEqualTo($start)) {
                    // Skip invalid ranges
                    continue;
                }
                $res = $pricingService->calculatePrice((int) $data['court_id'], $start, $end);
                $byDate[] = [
                    'date' => $d->toDateString(),
                    'start_time' => $st,
                    'end_time' => $et,
                    'total_amount' => $res['total_amount'],
                    'breakdowns' => $res['breakdowns'],
                ];
                $totalAmount += (float) $res['total_amount'];
                $occurrences++;
            }
        }

        return response()->json([
            'total_amount' => round($totalAmount, 2),
            'occurrences_count' => $occurrences,
            'by_date' => $byDate,
        ]);
    }
}
