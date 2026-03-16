<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CourtClosure;
use App\Models\Customer;
use Exception;
use Illuminate\Support\Facades\DB;

class BookingService
{
    protected PricingService $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::firstOrCreate(
                ['phone' => $data['customer_phone']],
                ['name' => $data['customer_name']]
            );

            $this->checkClosure($data['court_id'], $data['start_time'], $data['end_time']);
            $this->checkOverlap($data['court_id'], $data['start_time'], $data['end_time']);

            $booking = Booking::create([
                'code' => 'BK-'.now()->format('YmdHis').'-'.rand(100, 999),
                'customer_id' => $customer->id,
                'court_id' => $data['court_id'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => 'reserved',
                'note' => $data['note'] ?? null,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
            ]);

            return $booking;
        });
    }

    public function updateBooking(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            if (isset($data['customer_phone']) || isset($data['customer_name'])) {
                $customer = $booking->customer;
                if (isset($data['customer_phone'])) {
                    $customer->phone = $data['customer_phone'];
                }
                if (isset($data['customer_name'])) {
                    $customer->name = $data['customer_name'];
                }
                $customer->save();
            }

            $newCourtId = $data['court_id'] ?? $booking->court_id;
            $newStartTime = $data['start_time'] ?? $booking->start_time;
            $newEndTime = $data['end_time'] ?? $booking->end_time;

            if ($newCourtId != $booking->court_id ||
                $newStartTime != $booking->start_time ||
                $newEndTime != $booking->end_time) {
                $this->checkClosure($newCourtId, $newStartTime, $newEndTime);
                $this->checkOverlap($newCourtId, $newStartTime, $newEndTime, $booking->id);
            }

            $booking->update([
                'court_id' => $newCourtId,
                'start_time' => $newStartTime,
                'end_time' => $newEndTime,
                'note' => $data['note'] ?? $booking->note,
            ]);

            return $booking;
        });
    }

    public function moveBooking(Booking $booking, int $newCourtId, string $newStartTime, string $newEndTime): Booking
    {
        return DB::transaction(function () use ($booking, $newCourtId, $newStartTime, $newEndTime) {
            $this->checkClosure($newCourtId, $newStartTime, $newEndTime);
            $this->checkOverlap($newCourtId, $newStartTime, $newEndTime, $booking->id);

            $booking->update([
                'court_id' => $newCourtId,
                'start_time' => $newStartTime,
                'end_time' => $newEndTime,
            ]);

            return $booking;
        });
    }

    public function completeBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            if ($booking->status === 'cancelled') {
                throw new Exception('Không thể trả sân cho booking đã hủy.');
            }

            if ($booking->status !== 'completed') {
                $booking->update(['status' => 'completed']);
            }

            return $booking->fresh();
        });
    }

    public function checkOverlap($courtId, $startTime, $endTime, $excludeBookingId = null)
    {
        $query = Booking::where('court_id', $courtId)
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startTime, $endTime) {
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            });

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        if ($query->exists()) {
            throw new Exception('Sân đã có người đặt trong khung giờ này.');
        }
    }

    public function checkClosure($courtId, $startTime, $endTime)
    {
        $exists = CourtClosure::where('court_id', $courtId)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
        if ($exists) {
            throw new Exception('Khung giờ trùng lịch nghỉ của sân.');
        }
    }
}
