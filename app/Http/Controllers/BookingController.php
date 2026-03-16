<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveBookingRequest;
use App\Http\Requests\ResizeBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PricingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    protected BookingService $bookingService;

    protected PricingService $pricingService;

    public function __construct(BookingService $bookingService, PricingService $pricingService)
    {
        $this->bookingService = $bookingService;
        $this->pricingService = $pricingService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $query = Booking::with(['customer', 'court'])
            ->when($request->date, function ($q, $date) {
                $q->whereDate('start_time', $date);
            })
            ->when($request->court_id, function ($q, $courtId) {
                $q->where('court_id', $courtId);
            });

        return BookingResource::collection($query->get());
    }

    public function store(StoreBookingRequest $request)
    {
        try {
            $booking = $this->bookingService->createBooking($request->validated());

            return new BookingResource($booking->load(['customer', 'court']));
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'court_id' => [$e->getMessage()], // Attach error to a field or just generic
                ],
            ], 422);
        }
    }

    public function show(Booking $booking)
    {
        $this->authorize('view', $booking);

        return new BookingResource($booking->load(['customer', 'court', 'items.item', 'invoice']));
    }

    public function update(UpdateBookingRequest $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $booking = $this->bookingService->updateBooking($booking, $request->validated());

        return new BookingResource($booking->load(['customer', 'court']));
    }

    public function destroy(Booking $booking)
    {
        $this->authorize('delete', $booking);

        $booking->update(['status' => 'cancelled']);

        return response()->noContent();
    }

    public function move(MoveBookingRequest $request, Booking $booking)
    {
        $updatedBooking = $this->bookingService->moveBooking(
            $booking,
            $request->court_id,
            $request->start_time,
            $request->end_time
        );

        return new BookingResource($updatedBooking);
    }

    public function resize(ResizeBookingRequest $request, Booking $booking)
    {
        $updatedBooking = $this->bookingService->moveBooking(
            $booking,
            $booking->court_id, // Keep same court
            $request->start_time,
            $request->end_time
        );

        return new BookingResource($updatedBooking);
    }

    public function complete(Booking $booking)
    {
        $this->authorize('checkout', $booking);

        $booking = $this->bookingService->completeBooking($booking);

        return new BookingResource($booking->load(['customer', 'court']));
    }
}
