<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\BookingItemController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CourtAvailabilityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->group(function () {
    // Calendar Events (if needed for API access)
    Route::get('/calendar/events', [CalendarController::class, 'events']);

    // Booking Operations
    Route::apiResource('bookings', BookingController::class);
    Route::post('/bookings/{booking}/move', [BookingController::class, 'move']);
    Route::post('/bookings/{booking}/resize', [BookingController::class, 'resize']);
    Route::post('/bookings/{booking}/items', [BookingItemController::class, 'store']);

    // Customer Operations
    Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

    // Invoice & Payment
    Route::get('/bookings/{booking}/invoice', [InvoiceController::class, 'preview']);
    Route::post('/payments', [PaymentController::class, 'store']);

    // Items
    Route::apiResource('items', ItemController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

    // Court Availability
    Route::get('/courts/available', CourtAvailabilityController::class);
});
