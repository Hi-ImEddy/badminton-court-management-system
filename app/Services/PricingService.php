<?php

namespace App\Services;

use App\Models\PricingRule;
use Carbon\Carbon;

class PricingService
{
    public function calculatePrice(int $courtId, Carbon $startTime, Carbon $endTime, string $sportType = 'badminton'): array
    {
        if ($endTime->lessThanOrEqualTo($startTime)) {
            return [
                'total_amount' => 0,
                'breakdowns' => [],
            ];
        }

        $rules = PricingRule::where(function ($q) use ($courtId) {
                $q->where('court_id', $courtId)
                    ->orWhereNull('court_id');
            })
            ->where('sport_type', $sportType)
            ->orderBy('priority', 'desc')
            ->get();

        $dayOfWeek = $startTime->dayOfWeek;
        $defaultPrice = 100000;

        $preparedRules = $rules->filter(function ($rule) use ($dayOfWeek) {
            return empty($rule->days_of_week) || in_array($dayOfWeek, $rule->days_of_week);
        })->map(function ($rule) use ($startTime) {
            $ruleStart = $startTime->copy()->setTimeFromTimeString($rule->start_time);
            $ruleEnd = $startTime->copy()->setTimeFromTimeString($rule->end_time);
            if ($ruleEnd->lessThanOrEqualTo($ruleStart)) {
                $ruleEnd->addDay();
            }

            return [
                'rule' => $rule,
                'start' => $ruleStart,
                'end' => $ruleEnd,
            ];
        })->values();

        $points = [
            $startTime->copy(),
            $endTime->copy(),
        ];

        foreach ($preparedRules as $prepared) {
            $segmentStart = $startTime->copy();
            if ($prepared['start']->greaterThan($segmentStart)) {
                $segmentStart = $prepared['start']->copy();
            }
            $segmentEnd = $endTime->copy();
            if ($prepared['end']->lessThan($segmentEnd)) {
                $segmentEnd = $prepared['end']->copy();
            }
            if ($segmentEnd->greaterThan($segmentStart)) {
                $points[] = $segmentStart;
                $points[] = $segmentEnd;
            }
        }

        usort($points, function ($a, $b) {
            return $a->getTimestamp() <=> $b->getTimestamp();
        });

        $uniquePoints = [];
        $lastKey = null;
        foreach ($points as $point) {
            $key = $point->format('Y-m-d H:i:s');
            if ($key !== $lastKey) {
                $uniquePoints[] = $point;
                $lastKey = $key;
            }
        }

        $breakdowns = [];
        $totalAmount = 0;

        for ($i = 0; $i < count($uniquePoints) - 1; $i++) {
            $segmentStart = $uniquePoints[$i];
            $segmentEnd = $uniquePoints[$i + 1];
            if ($segmentEnd->lessThanOrEqualTo($segmentStart)) {
                continue;
            }

            $matched = null;
            foreach ($preparedRules as $prepared) {
                if ($segmentStart->greaterThanOrEqualTo($prepared['start']) && $segmentEnd->lessThanOrEqualTo($prepared['end'])) {
                    $matched = $prepared['rule'];
                    break;
                }
            }

            $pricePerHour = $matched ? (float) $matched->price_per_hour : $defaultPrice;
            $minutes = $segmentStart->diffInMinutes($segmentEnd);
            $amount = round(($minutes / 60) * $pricePerHour, 2);

            $totalAmount += $amount;

            $lastIndex = count($breakdowns) - 1;
            if ($lastIndex >= 0 &&
                $breakdowns[$lastIndex]['pricing_rule_id'] === ($matched?->id) &&
                $breakdowns[$lastIndex]['price_per_hour'] === $pricePerHour) {
                $breakdowns[$lastIndex]['end_time'] = $segmentEnd->toDateTimeString();
                $breakdowns[$lastIndex]['minutes'] += $minutes;
                $breakdowns[$lastIndex]['amount'] = round($breakdowns[$lastIndex]['amount'] + $amount, 2);
            } else {
                $breakdowns[] = [
                    'pricing_rule_id' => $matched?->id,
                    'start_time' => $segmentStart->toDateTimeString(),
                    'end_time' => $segmentEnd->toDateTimeString(),
                    'minutes' => $minutes,
                    'price_per_hour' => $pricePerHour,
                    'amount' => $amount,
                ];
            }
        }

        return [
            'total_amount' => round($totalAmount, 2),
            'breakdowns' => $breakdowns,
        ];
    }
}
