<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingItemRequest;
use App\Http\Resources\BookingItemResource;
use App\Models\Booking;
use App\Services\BookingItemService;
use Exception;

class BookingItemController extends Controller
{
    protected BookingItemService $bookingItemService;

    public function __construct(BookingItemService $bookingItemService)
    {
        $this->bookingItemService = $bookingItemService;
    }

    public function store(StoreBookingItemRequest $request, Booking $booking)
    {
        $this->authorize('checkout', $booking);

        try {
            $bookingItem = $this->bookingItemService->addItem(
                $booking,
                $request->item_id,
                $request->quantity,
                $request->unit_price
            );

            return (new BookingItemResource($bookingItem->load('item')))
                ->response()
                ->setStatusCode(201);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'item_id' => [$e->getMessage()],
                ],
            ], 422);
        }
    }
}
