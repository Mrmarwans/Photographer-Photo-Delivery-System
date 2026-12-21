<?php

namespace App\Http\Controllers\Photographer;

use App\Exceptions\GoogleDriveException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gallery\StoreGalleryRequest;
use App\Http\Requests\Gallery\UpdateGalleryRequest;
use App\Http\Resources\GalleryResource;
use App\Models\Gallery;
use App\Services\GoogleDriveService;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Gallery Controller
 * 
 * Tamil: Gallery CRUD operations + publish/unpublish
 * 
 * Handles:
 * - Gallery CRUD (linked to projects)
 * - Google Drive folder creation
 * - Publish/Unpublish functionality
 * - Authorization through GalleryPolicy
 */
class GalleryController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    private GoogleDriveService $driveService;

    public function __construct(GoogleDriveService $driveService)
    {
        $this->driveService = $driveService;
    }

    /**
     * Display a listing of galleries
     * Tamil: எல்லா galleries-யும் list பண்ணுறோம்
     * 
     * GET /api/photographer/galleries
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Gallery::class);

        $perPage = $request->input('per_page', 15);
        
        // Get photographer's galleries through projects
        // Tamil: Photographer-ன் projects-ன் galleries-ஐ எடுக்குறோம்
        $query = Gallery::query()
            ->whereHas('project', function ($query) {
                $query->where('photographer_id', auth()->id());
            })
            ->with(['project.customer.user', 'driveFolder'])
            ->withCount('photos');
        
        // Filter by project
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        
        // Search by title
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('title', 'like', "%{$search}%");
        }
        
        // Sort by latest
        $query->latest();
        
        $galleries = $query->paginate($perPage);
        
        return $this->success([
            'galleries' => GalleryResource::collection($galleries->items()),
            'pagination' => [
                'total' => $galleries->total(),
                'per_page' => $galleries->perPage(),
                'current_page' => $galleries->currentPage(),
                'last_page' => $galleries->lastPage(),
                'from' => $galleries->firstItem(),
                'to' => $galleries->lastItem(),
            ],
        ], 'Galleries retrieved successfully');
    }

    /**
     * Store a newly created gallery
     * Tamil: புதிய gallery உருவாக்குறோம் + Drive folder create பண்ணுறோம்
     * 
     * POST /api/photographer/galleries
     * 
     * @param StoreGalleryRequest $request
     * @return JsonResponse
     */
    public function store(StoreGalleryRequest $request): JsonResponse
    {
        $this->authorize('create', Gallery::class);

        try {
            DB::beginTransaction();
            
            // Create gallery
            // Tamil: Gallery-ஐ database-ல் create பண்ணுறோம்
            $gallery = Gallery::create($request->validated());
            
            // Load photographer's Google Drive connection
            // Tamil: Photographer-ன் Drive connection load பண்ணுறோம்
            try {
                $this->driveService->loadConnection(auth()->user());
                
                // Create Google Drive folder for this gallery
                // Tamil: Gallery-க்கான Drive folder உருவாக்குறோம்
                $driveFolder = $this->driveService->createGalleryFolder($gallery);
                
                Log::info('Gallery created with Drive folder', [
                    'gallery_id' => $gallery->id,
                    'folder_id' => $driveFolder->id,
                ]);
            } catch (GoogleDriveException $e) {
                // Gallery created but Drive folder creation failed
                // Tamil: Gallery create ஆச்சு, ஆனா Drive folder fail ஆச்சு
                Log::warning('Gallery created but Drive folder creation failed', [
                    'gallery_id' => $gallery->id,
                    'error' => $e->getMessage(),
                ]);
                
                // We still commit the transaction
                // User can manually connect Drive later
            }
            
            DB::commit();
            
            // Load relationships for response
            $gallery->load(['project.customer.user', 'driveFolder']);
            
            return $this->success(
                new GalleryResource($gallery),
                'Gallery created successfully',
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to create gallery', [
                'photographer_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            
            return $this->error('Failed to create gallery', 500);
        }
    }

    /**
     * Display the specified gallery
     * Tamil: ஒரு specific gallery-ஐ காட்டுறோம்
     * 
     * GET /api/photographer/galleries/{gallery}
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function show(Gallery $gallery): JsonResponse
    {
        $this->authorize('view', $gallery);

        $gallery->load(['project.customer.user', 'driveFolder'])
                ->loadCount('photos');
        
        return $this->success(
            new GalleryResource($gallery),
            'Gallery retrieved successfully'
        );
    }

    /**
     * Update the specified gallery
     * Tamil: Gallery-ஐ update பண்ணுறோம்
     * 
     * PUT/PATCH /api/photographer/galleries/{gallery}
     * 
     * @param UpdateGalleryRequest $request
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function update(UpdateGalleryRequest $request, Gallery $gallery): JsonResponse
    {
        $this->authorize('update', $gallery);

        try {
            DB::beginTransaction();
            
            $gallery->update($request->validated());
            
            // If title changed, update Drive folder name
            // Tamil: Title மாறுனா Drive folder name-யும் update பண்ணணும்
            if ($request->has('title') && $gallery->driveFolder) {
                // Note: Drive folder rename would require additional Drive API call
                // For now, we'll just log it. Can implement in future if needed.
                Log::info('Gallery title updated, Drive folder name may need manual update', [
                    'gallery_id' => $gallery->id,
                    'new_title' => $gallery->title,
                ]);
            }
            
            DB::commit();
            
            $gallery->load(['project.customer.user', 'driveFolder'])
                    ->loadCount('photos');
            
            return $this->success(
                new GalleryResource($gallery),
                'Gallery updated successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update gallery', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);
            
            return $this->error('Failed to update gallery', 500);
        }
    }

    /**
     * Remove the specified gallery
     * Tamil: Gallery-ஐ delete பண்ணுறோம் (Drive folder-ஐ delete பண்ணாம)
     * 
     * DELETE /api/photographer/galleries/{gallery}
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function destroy(Gallery $gallery): JsonResponse
    {
        $this->authorize('delete', $gallery);

        try {
            // Check if gallery has photos
            // Tamil: Gallery-ல் photos இருக்கான்னு check
            if ($gallery->photos()->exists()) {
                return $this->error(
                    'Cannot delete gallery with photos. Please delete all photos first.',
                    422
                );
            }
            
            DB::beginTransaction();
            
            // Delete Drive folder record first (to avoid foreign key constraint)
            // Tamil: Foreign key constraint avoid பண்ண முதல்ல Drive folder record delete
            if ($gallery->driveFolder) {
                $gallery->driveFolder->delete();
            }
            
            // Note: We don't delete the actual Drive folder in Google Drive
            // Photos remain safe in Drive even if gallery record is deleted
            // Tamil: Google Drive-ல் folder-ஐ delete பண்ணாம gallery record மட்டும் delete
            
            $gallery->delete();
            
            DB::commit();
            
            Log::info('Gallery deleted', [
                'gallery_id' => $gallery->id,
                'photographer_id' => auth()->id(),
            ]);
            
            return $this->success(null, 'Gallery deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete gallery', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);
            
            return $this->error('Failed to delete gallery', 500);
        }
    }

    /**
     * Publish gallery (make it accessible to customers)
     * Tamil: Gallery-ஐ publish பண்ணுறோம் (customers-க்கு காட்ட)
     * 
     * POST /api/photographer/galleries/{gallery}/publish
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function publish(Gallery $gallery): JsonResponse
    {
        $this->authorize('publish', $gallery);

        // Check if already published
        if ($gallery->status === 'published') {
            return $this->error('Gallery is already published', 422);
        }
        
        // Optional: Check if gallery has photos
        // Uncomment this after Phase 9 (Photo Upload) is complete
        // if ($gallery->photos()->count() === 0) {
        //     return $this->error('Cannot publish empty gallery. Please add photos first.', 422);
        // }
        
        try {
            DB::beginTransaction();
            
            $gallery->update([
                'status' => 'published',
                'published_at' => now(),
            ]);
            
            DB::commit();
            
            Log::info('Gallery published', [
                'gallery_id' => $gallery->id,
                'photographer_id' => auth()->id(),
            ]);
            
            $gallery->load(['project.customer.user', 'driveFolder'])
                    ->loadCount('photos');
            
            return $this->success(
                new GalleryResource($gallery),
                'Gallery published successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to publish gallery', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);
            
            return $this->error('Failed to publish gallery', 500);
        }
    }

    /**
     * Unpublish gallery (hide from customers)
     * Tamil: Gallery-ஐ unpublish பண்ணுறோம் (customers-லிருந்து மறைக்க)
     * 
     * POST /api/photographer/galleries/{gallery}/unpublish
     * 
     * @param Gallery $gallery
     * @return JsonResponse
     */
    public function unpublish(Gallery $gallery): JsonResponse
    {
        $this->authorize('unpublish', $gallery);

        // Check if already draft
        if ($gallery->status === 'draft') {
            return $this->error('Gallery is already in draft status', 422);
        }
        
        try {
            DB::beginTransaction();
            
            $gallery->update([
                'status' => 'draft',
                // Keep published_at for record keeping
            ]);
            
            DB::commit();
            
            Log::info('Gallery unpublished', [
                'gallery_id' => $gallery->id,
                'photographer_id' => auth()->id(),
            ]);
            
            $gallery->load(['project.customer.user', 'driveFolder'])
                    ->loadCount('photos');
            
            return $this->success(
                new GalleryResource($gallery),
                'Gallery unpublished successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to unpublish gallery', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);
            
            return $this->error('Failed to unpublish gallery', 500);
        }
    }
}
