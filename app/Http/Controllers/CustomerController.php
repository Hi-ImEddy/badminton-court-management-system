<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Resources\BookingResource;
use App\Models\Booking;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Customer::class);

        $query = Customer::query()
            ->withCount('bookings');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $customers = $query->latest()->paginate(10);

        return CustomerResource::collection($customers);
    }

    public function lookup(Request $request)
    {
        $this->authorize('viewAny', Customer::class);

        $phone = $request->query('phone');
        if (!$phone) {
            return response()->json(['message' => 'Vui lòng nhập số điện thoại.'], 422);
        }

        $customer = Customer::where('phone', $phone)->first();
        if (!$customer) {
            return response()->noContent();
        }

        return new CustomerResource($customer);
    }

    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return new CustomerResource($customer);
    }

    public function show(Customer $customer)
    {
        $this->authorize('view', $customer);
        
        return new CustomerResource($customer->loadCount('bookings'));
    }

    public function page(Customer $customer)
    {
        $this->authorize('view', $customer);
        $customer->loadCount('bookings');
        $initialBookings = Booking::with(['court'])
            ->where('customer_id', $customer->id)
            ->latest('start_time')
            ->paginate(10);
        $bookingsResource = BookingResource::collection($initialBookings)->response()->getData(true);
        return Inertia::render('Customers/Show', [
            'customer' => new CustomerResource($customer),
            'initialBookings' => $bookingsResource,
        ]);
    }

    public function bookings(Customer $customer, Request $request)
    {
        $this->authorize('view', $customer);

        $search = trim((string) $request->query('search', ''));
        $query = Booking::with(['court'])
            ->where('customer_id', $customer->id)
            ->latest('start_time');

        if ($search !== '') {
            $normalizedSearch = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $search));

            $query->where(function ($q) use ($search, $normalizedSearch) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");

                if ($normalizedSearch !== '') {
                    $q->orWhereRaw(
                        "LOWER(REPLACE(REPLACE(code, '-', ''), ' ', '')) LIKE ?",
                        ["%{$normalizedSearch}%"]
                    );
                }
            });
        }

        $bookings = $query->paginate(10);
        return BookingResource::collection($bookings);
    }


    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return new CustomerResource($customer);
    }

    public function destroy(Customer $customer)
    {
        $this->authorize('delete', $customer);

        if ($customer->bookings()->exists()) {
            return response()->json([
                'message' => 'Không thể xóa khách hàng vì vẫn còn đơn đặt sân liên quan.'
            ], 422);
        }

        $customer->delete();

        return response()->noContent();
    }
}
