<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class CustomerController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    private const MAX_PER_PAGE = 100;

    /**
     * List the authenticated photographer's customers.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $perPage = min(max((int) $request->input('per_page', 15), 1), self::MAX_PER_PAGE);
        $search = trim((string) $request->input('search', ''));

        $query = Customer::with('user')
            ->where('photographer_id', $request->user()->id)
            ->withCount(['projects', 'galleries'])
            ->latest();

        if ($search !== '') {
            // Grouped inside whereHas, so it can never widen the photographer filter above.
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate($perPage);

        return $this->successResponse([
            'customers' => CustomerResource::collection($customers->items()),
            'pagination' => [
                'total' => $customers->total(),
                'per_page' => $customers->perPage(),
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'from' => $customers->firstItem(),
                'to' => $customers->lastItem(),
            ],
        ], 'Customers retrieved successfully');
    }

    /**
     * Add a customer. Customers sign in with an email code, so they have no password.
     * If the email already belongs to a customer account (for example, a customer of
     * another photographer), that account is linked instead of creating a duplicate.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $photographerId = $request->user()->id;
        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser && ! $existingUser->isCustomer()) {
            return $this->validationErrorResponse([
                'email' => ['This email belongs to a studio account and cannot be added as a customer.'],
            ]);
        }

        if ($existingUser && Customer::where('photographer_id', $photographerId)->where('user_id', $existingUser->id)->exists()) {
            return $this->validationErrorResponse([
                'email' => ['This customer is already in your list.'],
            ]);
        }

        try {
            $customer = DB::transaction(function () use ($request, $existingUser, $photographerId) {
                $user = $existingUser ?? User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => null,
                    'role' => 'customer',
                ]);

                return Customer::create([
                    'photographer_id' => $photographerId,
                    'user_id' => $user->id,
                    'phone' => $request->phone,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Two identical requests arrived at the same time; the first one won.
            return $this->validationErrorResponse([
                'email' => ['This customer is already in your list.'],
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('Could not save the customer. Please try again.', 500);
        }

        $customer->load('user')->loadCount(['projects', 'galleries']);

        return $this->createdResponse(new CustomerResource($customer), 'Customer created successfully');
    }

    /**
     * Show one of the photographer's customers.
     */
    public function show(Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);

        $customer->load('user')->loadCount(['projects', 'galleries']);

        return $this->successResponse(new CustomerResource($customer), 'Customer retrieved successfully');
    }

    /**
     * Update a customer's name, email or phone.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);

        $user = $customer->user;
        $userUpdates = array_filter(
            $request->only(['name', 'email']),
            fn ($value, $field) => $value !== $user->{$field},
            ARRAY_FILTER_USE_BOTH
        );

        // The email decides who can open galleries with a one-time code. If this customer
        // account is shared with another photographer, changing it here would also change
        // who can open that photographer's galleries, so it is not allowed.
        if ($userUpdates !== [] && $this->isSharedWithAnotherPhotographer($customer)) {
            return $this->errorResponse(
                'This customer is also linked to another studio, so their name and email cannot be changed here.',
                422
            );
        }

        try {
            DB::transaction(function () use ($request, $customer, $user, $userUpdates) {
                if ($userUpdates !== []) {
                    $user->update($userUpdates);
                }

                if ($request->has('phone')) {
                    $customer->update(['phone' => $request->phone]);
                }
            });
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('Could not update the customer. Please try again.', 500);
        }

        $customer->load('user')->loadCount(['projects', 'galleries']);

        return $this->successResponse(new CustomerResource($customer), 'Customer updated successfully');
    }

    /**
     * Remove a customer from the photographer's list. The customer's user account is
     * kept, because it may be linked to other photographers and to activity history.
     */
    public function destroy(Customer $customer): JsonResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->projects()->exists()) {
            return $this->errorResponse(
                'Cannot delete customer with existing projects. Please delete projects first.',
                422
            );
        }

        if ($customer->galleryAccess()->exists()) {
            return $this->errorResponse(
                'Cannot delete customer with gallery access. Please revoke access first.',
                422
            );
        }

        try {
            $customer->delete();
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('Could not delete the customer. Please try again.', 500);
        }

        return $this->successResponse(null, 'Customer deleted successfully');
    }

    private function isSharedWithAnotherPhotographer(Customer $customer): bool
    {
        return Customer::where('user_id', $customer->user_id)
            ->where('photographer_id', '!=', $customer->photographer_id)
            ->exists();
    }
}
