<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gallery;
use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer Gallery Controller
 * 
 * Handles customer gallery access with authorization checks.
 * Customers can only access galleries they have been granted access to.
 */
class GalleryController extends Controller
{
    /**
     * Get all galleries accessible to the authenticated customer
     * 
     * Returns only:
     * - Published galleries
     * - Non-expired galleries
     * - Galleries with active gallery_access record
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Get authenticated customer
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // Get current token for thumbnail URLs
        $token = $request->bearerToken();

        // Get galleries with active access
        // Security: Only published, non-expired galleries with active access
        $galleries = Gallery::query()
            ->whereHas('customers', function ($query) use ($customer) {
                $query->where('customers.id', $customer->id)
                      ->where('gallery_access.status', 'active');
            })
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->with([
                'project.customer.user',
                'photos' => function ($query) {
                    $query->select('id', 'gallery_id', 'original_name', 'thumbnail_path');
                }
            ])
            ->orderBy('published_at', 'desc')
            ->get()
            ->map(function ($gallery) use ($token) {
                return [
                    'id' => $gallery->id,
                    'title' => $gallery->title,
                    'description' => $gallery->description,
                    'published_at' => $gallery->published_at?->toIso8601String(),
                    'expires_at' => $gallery->expires_at?->toIso8601String(),
                    'allow_downloads' => $gallery->allow_downloads,
                    'photo_count' => $gallery->photos->count(),
                    'cover_photo' => $gallery->photos->first() ? [
                        'id' => $gallery->photos->first()->id,
                        'thumbnail_url' => "/api/customer/galleries/{$gallery->id}/photos/{$gallery->photos->first()->id}/thumbnail?token={$token}",
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'galleries' => $galleries,
            ],
        ]);
    }

    /**
     * Get a specific gallery with photos
     * 
     * Security checks:
     * - Customer must have active access
     * - Gallery must be published
     * - Gallery must not be expired
     *
     * @param Request $request
     * @param int $galleryId
     * @return JsonResponse
     */
    public function show(Request $request, int $galleryId): JsonResponse
    {
        // Get authenticated customer
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // Get current token for thumbnail URLs
        $token = $request->bearerToken();

        // Find gallery with authorization check
        $gallery = Gallery::query()
            ->where('id', $galleryId)
            ->whereHas('customers', function ($query) use ($customer) {
                $query->where('customers.id', $customer->id)
                      ->where('gallery_access.status', 'active');
            })
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->with([
                'project.customer.user',
                'photos' => function ($query) {
                    $query->select('id', 'gallery_id', 'original_name', 'preview_path', 'thumbnail_path', 'size_bytes', 'provider_file_id');
                }
            ])
            ->first();

        if (!$gallery) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not found or access denied.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'gallery' => [
                    'id' => $gallery->id,
                    'title' => $gallery->title,
                    'description' => $gallery->description,
                    'published_at' => $gallery->published_at?->toIso8601String(),
                    'expires_at' => $gallery->expires_at?->toIso8601String(),
                    'allow_downloads' => $gallery->allow_downloads,
                    'photo_count' => $gallery->photos->count(),
                    'photos' => $gallery->photos->map(function ($photo) use ($gallery, $token) {
                        return [
                            'id' => $photo->id,
                            'file_name' => $photo->original_name,
                            'file_size' => $photo->size_bytes,
                            'thumbnail_url' => "/api/customer/galleries/{$gallery->id}/photos/{$photo->id}/thumbnail?token={$token}",
                            'preview_url' => "/api/customer/galleries/{$gallery->id}/photos/{$photo->id}/thumbnail?token={$token}",
                        ];
                    }),
                ],
            ],
        ]);
    }

    /**
     * Get photos for a specific gallery (alternative endpoint)
     * 
     * @param Request $request
     * @param int $galleryId
     * @return JsonResponse
     */
    public function photos(Request $request, int $galleryId): JsonResponse
    {
        // Get authenticated customer
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // Get current token for thumbnail URLs
        $token = $request->bearerToken();

        // Verify gallery access
        $hasAccess = Gallery::query()
            ->where('id', $galleryId)
            ->whereHas('customers', function ($query) use ($customer) {
                $query->where('customers.id', $customer->id)
                      ->where('gallery_access.status', 'active');
            })
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not found or access denied.',
            ], 404);
        }

        // Get photos
        $photos = Photo::where('gallery_id', $galleryId)
            ->select('id', 'gallery_id', 'original_name', 'preview_path', 'thumbnail_path', 'size_bytes')
            ->get()
            ->map(function ($photo) use ($galleryId, $token) {
                return [
                    'id' => $photo->id,
                    'file_name' => $photo->original_name,
                    'file_size' => $photo->size_bytes,
                    'thumbnail_url' => "/api/customer/galleries/{$galleryId}/photos/{$photo->id}/thumbnail?token={$token}",
                    'preview_url' => "/api/customer/galleries/{$galleryId}/photos/{$photo->id}/thumbnail?token={$token}",
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'photos' => $photos,
            ],
        ]);
    }
}
