<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gallery;
use App\Models\GalleryAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GalleryAccessController extends Controller
{
    /**
     * Get all customers with access to a gallery
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function index(Gallery $gallery): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Get all customers with access to this gallery (active and revoked)
        $galleryAccess = GalleryAccess::where('gallery_id', $gallery->id)
            ->with(['customer.user:id,name,email', 'customer:id,user_id,phone'])
            ->orderBy('granted_at', 'desc')
            ->get();

        $formattedAccess = $galleryAccess->map(function ($access) {
            return [
                'id' => $access->id,
                'customer' => [
                    'id' => $access->customer->id,
                    'name' => $access->customer->user->name,
                    'email' => $access->customer->user->email,
                    'phone' => $access->customer->phone,
                ],
                'status' => $access->status,
                'granted_at' => $access->granted_at,
                'revoked_at' => $access->revoked_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'gallery_id' => $gallery->id,
                'gallery_name' => $gallery->name,
                'total_customers' => $galleryAccess->count(),
                'active_customers' => $galleryAccess->where('status', 'active')->count(),
                'revoked_customers' => $galleryAccess->where('status', 'revoked')->count(),
                'access_list' => $formattedAccess,
            ],
        ], 200);
    }

    /**
     * Grant access to a customer for a gallery
     * 
     * @param Request $request
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function grant(Request $request, Gallery $gallery): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Validate request
        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where(function ($query) use ($photographerId) {
                    $query->where('photographer_id', $photographerId);
                }),
            ],
        ]);

        $customerId = $validated['customer_id'];

        // Check if customer already has access
        $existingAccess = GalleryAccess::where('gallery_id', $gallery->id)
            ->where('customer_id', $customerId)
            ->first();

        if ($existingAccess) {
            if ($existingAccess->status === 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer already has active access to this gallery',
                ], 400);
            }

            // If access was revoked, reactivate it
            $existingAccess->update([
                'status' => 'active',
                'granted_at' => now(),
                'revoked_at' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Customer access reactivated successfully',
                'data' => [
                    'access_id' => $existingAccess->id,
                    'gallery_id' => $gallery->id,
                    'customer_id' => $customerId,
                    'status' => 'active',
                    'granted_at' => $existingAccess->granted_at,
                ],
            ], 200);
        }

        // Create new access
        $access = GalleryAccess::create([
            'gallery_id' => $gallery->id,
            'customer_id' => $customerId,
            'status' => 'active',
            'granted_at' => now(),
            'revoked_at' => null,
        ]);

        // Get customer details
        $customer = Customer::find($customerId);

        return response()->json([
            'success' => true,
            'message' => 'Customer access granted successfully',
            'data' => [
                'access_id' => $access->id,
                'gallery_id' => $gallery->id,
                'gallery_name' => $gallery->name,
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                ],
                'status' => 'active',
                'granted_at' => $access->granted_at,
            ],
        ], 201);
    }

    /**
     * Revoke access for a customer
     * 
     * @param Gallery $gallery
     * @param Customer $customer
     * @return JsonResponse
     */
    public function revoke(Gallery $gallery, Customer $customer): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Verify customer belongs to photographer
        if ($customer->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This customer does not belong to you',
            ], 403);
        }

        $customerId = $customer->id;

        // Find active access
        $access = GalleryAccess::where('gallery_id', $gallery->id)
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->first();

        if (!$access) {
            return response()->json([
                'success' => false,
                'message' => 'Customer does not have active access to this gallery',
            ], 404);
        }

        // Revoke access
        $access->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);

        // Get customer details
        $customer = Customer::find($customerId);

        return response()->json([
            'success' => true,
            'message' => 'Customer access revoked successfully',
            'data' => [
                'access_id' => $access->id,
                'gallery_id' => $gallery->id,
                'gallery_name' => $gallery->name,
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                ],
                'status' => 'revoked',
                'granted_at' => $access->granted_at,
                'revoked_at' => $access->revoked_at,
            ],
        ], 200);
    }

    /**
     * Get list of customers who can be granted access
     * (All customers belonging to photographer who don't have active access)
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function availableCustomers(Gallery $gallery): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Get all photographer's customers
        $allCustomers = Customer::where('photographer_id', $photographerId)
            ->with('user:id,name,email')
            ->select('id', 'user_id', 'phone')
            ->get();

        // Get customers with active access to this gallery
        $customersWithAccess = GalleryAccess::where('gallery_id', $gallery->id)
            ->where('status', 'active')
            ->pluck('customer_id');

        // Filter out customers who already have access
        $availableCustomers = $allCustomers->whereNotIn('id', $customersWithAccess)->values();

        // Format customer data
        $formattedCustomers = $availableCustomers->map(function ($customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->user->name,
                'email' => $customer->user->email,
                'phone' => $customer->phone,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'gallery_id' => $gallery->id,
                'gallery_name' => $gallery->name,
                'total_available' => $availableCustomers->count(),
                'customers' => $formattedCustomers,
            ],
        ], 200);
    }

    /**
     * Bulk grant access to multiple customers
     * 
     * @param Request $request
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function bulkGrant(Request $request, Gallery $gallery): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Validate request
        $validated = $request->validate([
            'customer_ids' => 'required|array|min:1|max:50',
            'customer_ids.*' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where(function ($query) use ($photographerId) {
                    $query->where('photographer_id', $photographerId);
                }),
            ],
        ]);

        $customerIds = $validated['customer_ids'];
        $granted = [];
        $skipped = [];
        $reactivated = [];

        DB::beginTransaction();
        
        try {
            foreach ($customerIds as $customerId) {
                // Check if customer already has access
                $existingAccess = GalleryAccess::where('gallery_id', $gallery->id)
                    ->where('customer_id', $customerId)
                    ->first();

                if ($existingAccess) {
                    if ($existingAccess->status === 'active') {
                        $skipped[] = $customerId;
                        continue;
                    }

                    // Reactivate if revoked
                    $existingAccess->update([
                        'status' => 'active',
                        'granted_at' => now(),
                        'revoked_at' => null,
                    ]);
                    $reactivated[] = $customerId;
                } else {
                    // Create new access
                    GalleryAccess::create([
                        'gallery_id' => $gallery->id,
                        'customer_id' => $customerId,
                        'status' => 'active',
                        'granted_at' => now(),
                        'revoked_at' => null,
                    ]);
                    $granted[] = $customerId;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Bulk access grant completed',
                'data' => [
                    'gallery_id' => $gallery->id,
                    'gallery_name' => $gallery->name,
                    'summary' => [
                        'total_requested' => count($customerIds),
                        'newly_granted' => count($granted),
                        'reactivated' => count($reactivated),
                        'skipped_already_active' => count($skipped),
                    ],
                    'granted_customer_ids' => $granted,
                    'reactivated_customer_ids' => $reactivated,
                    'skipped_customer_ids' => $skipped,
                ],
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to grant bulk access',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk revoke access from multiple customers
     * 
     * @param Request $request
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function bulkRevoke(Request $request, Gallery $gallery): JsonResponse
    {
        // Authorization: Verify photographer owns this gallery
        $photographerId = auth()->id();
        
        if ($gallery->project->photographer_id !== $photographerId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ], 403);
        }

        // Validate request
        $validated = $request->validate([
            'customer_ids' => 'required|array|min:1|max:50',
            'customer_ids.*' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where(function ($query) use ($photographerId) {
                    $query->where('photographer_id', $photographerId);
                }),
            ],
        ]);

        $customerIds = $validated['customer_ids'];

        // Revoke access for all specified customers
        $revokedCount = GalleryAccess::where('gallery_id', $gallery->id)
            ->whereIn('customer_id', $customerIds)
            ->where('status', 'active')
            ->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Bulk access revoke completed',
            'data' => [
                'gallery_id' => $gallery->id,
                'gallery_name' => $gallery->name,
                'summary' => [
                    'total_requested' => count($customerIds),
                    'revoked_count' => $revokedCount,
                ],
            ],
        ], 200);
    }
}
