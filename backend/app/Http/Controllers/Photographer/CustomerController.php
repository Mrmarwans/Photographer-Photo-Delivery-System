<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CustomerController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    /**
     * Display a listing of customers for the authenticated photographer.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');

        $query = Customer::with(['user', 'projects'])
            ->where('photographer_id', $request->user()->id)
            ->withCount(['projects', 'galleries']);

        // Search by customer name or email
        if ($search) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Sort by most recent first
        $query->latest();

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
     * Store a newly created customer.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        try {
            DB::beginTransaction();

            // Create user account for customer
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'customer',
                'email_verified_at' => now(), // Auto-verify for now
            ]);

            // Create customer record linked to photographer
            $customer = Customer::create([
                'photographer_id' => $request->user()->id,
                'user_id' => $user->id,
                'phone' => $request->phone,
            ]);

            // Load relationships
            $customer->load(['user', 'projects']);
            $customer->loadCount(['projects', 'galleries']);

            DB::commit();

            return $this->createdResponse(
                new CustomerResource($customer),
                'Customer created successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            return $this->errorResponse(
                'Failed to create customer: ' . $e->getMessage(),
                500
            );
        }
    }

    /**
     * Display the specified customer.
     */
    public function show(Request $request, Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);

        $customer->load(['user', 'projects.gallery', 'galleries']);
        $customer->loadCount(['projects', 'galleries']);

        return $this->successResponse(
            new CustomerResource($customer),
            'Customer retrieved successfully'
        );
    }

    /**
     * Update the specified customer.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);

        try {
            DB::beginTransaction();

            // Update customer's user account if name or email changed
            if ($request->has('name') || $request->has('email') || $request->has('password')) {
                $userUpdates = [];
                
                if ($request->has('name')) {
                    $userUpdates['name'] = $request->name;
                }
                
                if ($request->has('email')) {
                    $userUpdates['email'] = $request->email;
                }
                
                if ($request->filled('password')) {
                    $userUpdates['password'] = Hash::make($request->password);
                }
                
                if (!empty($userUpdates)) {
                    $customer->user->update($userUpdates);
                }
            }

            // Update customer phone
            if ($request->has('phone')) {
                $customer->update([
                    'phone' => $request->phone,
                ]);
            }

            // Reload relationships
            $customer->load(['user', 'projects']);
            $customer->loadCount(['projects', 'galleries']);

            DB::commit();

            return $this->successResponse(
                new CustomerResource($customer),
                'Customer updated successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            return $this->errorResponse(
                'Failed to update customer: ' . $e->getMessage(),
                500
            );
        }
    }

    /**
     * Remove the specified customer.
     */
    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        $this->authorize('delete', $customer);

        try {
            DB::beginTransaction();

            // Check if customer has projects
            if ($customer->projects()->count() > 0) {
                return $this->errorResponse(
                    'Cannot delete customer with existing projects. Please delete projects first.',
                    422
                );
            }

            // Check if customer has gallery access
            if ($customer->galleryAccess()->count() > 0) {
                return $this->errorResponse(
                    'Cannot delete customer with gallery access. Please revoke access first.',
                    422
                );
            }

            // Delete customer record
            $customer->delete();

            // Optionally delete the user account
            // Note: Be careful with this - consider soft deletes or keeping the user account
            // For now, we'll keep the user account for data integrity
            // $customer->user->delete();

            DB::commit();

            return $this->successResponse(
                null,
                'Customer deleted successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            return $this->errorResponse(
                'Failed to delete customer: ' . $e->getMessage(),
                500
            );
        }
    }
}
