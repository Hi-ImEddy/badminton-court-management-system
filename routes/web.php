<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingItemController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CourtClosureController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\CourtOperatingHourController;
use App\Http\Controllers\CourtPricingRuleController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalOperatingHourController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringBookingController;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard/live-kpis', [DashboardController::class, 'liveKpis'])->name('dashboard.live-kpis');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');

    // Internal API Routes (Using Session Auth)
    Route::get('/calendar/events', [CalendarController::class, 'events']);
    Route::get('/calendar/closures', [CalendarController::class, 'closures']);
    Route::get('/calendar/daily-summary', [CalendarController::class, 'dailySummary']);
    Route::get('/calendar/operating-hours', [CalendarController::class, 'operatingHours']);

    Route::apiResource('bookings', BookingController::class);
    Route::post('/bookings/{booking}/move', [BookingController::class, 'move']);
    Route::post('/bookings/{booking}/resize', [BookingController::class, 'resize']);
    Route::post('/bookings/{booking}/complete', [BookingController::class, 'complete']);
    Route::post('/bookings/{booking}/items', [BookingItemController::class, 'store']);
    Route::post('/bookings/recurring', [RecurringBookingController::class, 'store']);

    // Customer Management
    Route::get('/customers', function (Request $request) {
        $customers = Customer::query()
            ->withCount('bookings')
            ->latest()
            ->paginate(10);
        $resource = CustomerResource::collection($customers);
        $initial = $resource->response()->getData(true);

        return Inertia::render('Customers/Index', [
            'initial' => $initial,
        ]);
    })->name('customers.index');

    Route::get('/customers/lookup', [CustomerController::class, 'lookup'])->name('customers.lookup');
    Route::get('/customers/data', [CustomerController::class, 'index'])->name('customers.data');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/customers/{customer}/page', [CustomerController::class, 'page'])->name('customers.page');
    Route::get('/customers/{customer}/bookings', [CustomerController::class, 'bookings'])->name('customers.bookings');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

    Route::get('/items', function () {
        return Inertia::render('Items/Index');
    })->name('items.index');

    Route::get('/items/data', [ItemController::class, 'index']);
    Route::post('/items', [ItemController::class, 'store']);
    Route::put('/items/{item}', [ItemController::class, 'update']);
    Route::delete('/items/{item}', [ItemController::class, 'destroy']);

    Route::get('/courts', [CourtController::class, 'page'])->name('courts.index');
    Route::get('/courts/data', [CourtController::class, 'index']);
    Route::post('/courts', [CourtController::class, 'store']);
    Route::put('/courts/{court}', [CourtController::class, 'update']);
    Route::delete('/courts/{court}', [CourtController::class, 'destroy']);
    Route::get('/courts/{court}/edit', [CourtController::class, 'edit'])->name('courts.edit');

    Route::get('/courts/{court}/operating-hours', [CourtOperatingHourController::class, 'index']);
    Route::post('/courts/{court}/operating-hours', [CourtOperatingHourController::class, 'store']);
    Route::put('/courts/{court}/operating-hours/{operatingHour}', [CourtOperatingHourController::class, 'update']);
    Route::delete('/courts/{court}/operating-hours/{operatingHour}', [CourtOperatingHourController::class, 'destroy']);

    Route::get('/courts/{court}/closures', [CourtClosureController::class, 'index']);
    Route::post('/courts/{court}/closures', [CourtClosureController::class, 'store']);
    Route::put('/courts/{court}/closures/{closure}', [CourtClosureController::class, 'update']);
    Route::delete('/courts/{court}/closures/{closure}', [CourtClosureController::class, 'destroy']);
    Route::post('/courts/{court}/operating-hours/copy', [CourtOperatingHourController::class, 'copy']);

    // Pricing rules per court
    Route::get('/courts/{court}/pricing-rules', [CourtPricingRuleController::class, 'index']);
    Route::post('/courts/{court}/pricing-rules', [CourtPricingRuleController::class, 'store']);
    Route::put('/courts/{court}/pricing-rules/{pricingRule}', [CourtPricingRuleController::class, 'update']);
    Route::delete('/courts/{court}/pricing-rules/{pricingRule}', [CourtPricingRuleController::class, 'destroy']);
    Route::post('/courts/{court}/pricing-rules/copy', [CourtPricingRuleController::class, 'copy']);

    Route::get('/operating-hours/defaults', [GlobalOperatingHourController::class, 'index']);
    Route::post('/operating-hours/defaults', [GlobalOperatingHourController::class, 'store']);
    Route::put('/operating-hours/defaults/{globalOperatingHour}', [GlobalOperatingHourController::class, 'update']);
    Route::delete('/operating-hours/defaults/{globalOperatingHour}', [GlobalOperatingHourController::class, 'destroy']);

    // Invoice & Payment
    Route::get('/bookings/{booking}/invoice', [InvoiceController::class, 'preview']);
    Route::post('/payments', [PaymentController::class, 'store']);

    // Pricing preview
    Route::post('/pricing/preview', [PricingController::class, 'preview']);
    Route::post('/pricing/recurring-preview', [PricingController::class, 'recurringPreview']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
