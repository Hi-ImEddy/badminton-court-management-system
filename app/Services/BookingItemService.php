<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Item;
use Exception;
use Illuminate\Support\Facades\DB;

class BookingItemService
{
    protected InvoiceService $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    public function addItem(Booking $booking, int $itemId, int $quantity, ?float $unitPrice = null): BookingItem
    {
        return DB::transaction(function () use ($booking, $itemId, $quantity, $unitPrice) {
            $item = Item::findOrFail($itemId);

            if (!$item->is_active) {
                throw new Exception('Sản phẩm không còn hoạt động');
            }

            if ($quantity < 1) {
                throw new Exception('Số lượng không hợp lệ');
            }

            if ($item->track_inventory && $item->stock_quantity < $quantity) {
                throw new Exception('Không đủ tồn kho');
            }

            $price = $unitPrice ?? (float) $item->sale_price;
            $total = round($price * $quantity, 2);

            $bookingItem = BookingItem::create([
                'booking_id' => $booking->id,
                'item_id' => $item->id,
                'quantity' => $quantity,
                'unit_price' => $price,
                'total_price' => $total,
            ]);

            if ($item->track_inventory) {
                $item->decrement('stock_quantity', $quantity);
            }

            $booking->loadMissing('invoice');
            if ($booking->invoice && in_array($booking->invoice->status, ['pending', 'partial'])) {
                $this->invoiceService->recalculateInvoice($booking);
            }

            return $bookingItem;
        });
    }
}
