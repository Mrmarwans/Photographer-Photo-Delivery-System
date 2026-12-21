<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Photo\ReorderPhotosRequest;
use App\Http\Requests\Photo\UpdatePhotoRequest;
use App\Http\Requests\Photo\UploadPhotoRequest;
use App\Http\Resources\PhotoResource;
use App\Jobs\ProcessPhotoUpload;
use App\Models\Gallery;
use App\Models\Photo;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    /**
     * List all photos in a gallery
     * Tamil: Gallery-ல் உள்ள எல்லா photos-ஐயும் list பண்ணு
     * 
     * GET /api/photographer/galleries/{gallery}/photos
     */
    public function index(Gallery $gallery): JsonResponse
    {
        $this->authorize('viewAny', [Photo::class, $gallery]);

        $photos = $gallery->photos()
            ->orderBy('id', 'asc')
            ->paginate(50);

        return $this->success([
            'photos' => PhotoResource::collection($photos),
            'meta' => [
                'total' => $photos->total(),
                'per_page' => $photos->perPage(),
                'current_page' => $photos->currentPage(),
                'last_page' => $photos->lastPage(),
            ],
        ]);
    }

    /**
     * Upload photos to gallery (High-Performance with Queue)
     * Tamil: Gallery-க்கு photos upload பண்ணு (Queue-ஓட 10x வேகமா!)
     * 
     * POST /api/photographer/galleries/{gallery}/photos
     */
    public function store(UploadPhotoRequest $request, Gallery $gallery): JsonResponse
    {
        $this->authorize('create', [Photo::class, $gallery]);

        try {
            // Check if gallery has Drive folder
            if (!$gallery->driveFolder || !$gallery->driveFolder->drive_folder_id) {
                return $this->error('Gallery does not have a Google Drive folder', 400);
            }

            $galleryFolderId = $gallery->driveFolder->drive_folder_id;
            $photographerId = auth()->id();
            $uploadedFiles = $request->file('photos');
            $batchId = Str::uuid()->toString();
            $photoRecords = [];

            DB::beginTransaction();

            // Store files temporarily and create pending photo records
            // Tamil: Files-ஐ temporarily store பண்ணி, pending photo records create பண்ணு
            foreach ($uploadedFiles as $index => $uploadedFile) {
                // Store file temporarily
                $tempPath = $uploadedFile->store('temp/photos', 'local');

                // Create pending photo record
                $photo = Photo::create([
                    'gallery_id' => $gallery->id,
                    'provider' => 'google_drive',
                    'original_name' => $uploadedFile->getClientOriginalName(),
                    'provider_file_id' => null, // Will be set after upload
                    'mime_type' => $uploadedFile->getMimeType(),
                    'size_bytes' => $uploadedFile->getSize(),
                    'width' => null,
                    'height' => null,
                    'preview_path' => null,
                    'thumbnail_path' => null,
                    'processing_status' => 'pending',
                ]);

                // Dispatch background job to upload to Google Drive
                // Tamil: Background job-ஐ dispatch பண்ணு Drive-க்கு upload பண்ண
                ProcessPhotoUpload::dispatch(
                    $photo,
                    $tempPath,
                    $galleryFolderId,
                    $photographerId
                )->onQueue('photo-uploads');

                $photoRecords[] = $photo;
            }

            DB::commit();

            Log::info('Photos queued for upload', [
                'gallery_id' => $gallery->id,
                'photographer_id' => $photographerId,
                'batch_id' => $batchId,
                'total_photos' => count($photoRecords),
            ]);

            return $this->success([
                'message' => 'Photos queued for upload. Processing in background.',
                'batch_id' => $batchId,
                'total_photos' => count($photoRecords),
                'photos' => PhotoResource::collection($photoRecords),
                'status_check_url' => route('photographer.photos.status', ['gallery' => $gallery->id]),
            ], 'Photos upload started', 202); // 202 Accepted

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to queue photo uploads', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);

            return $this->error('Failed to upload photos: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get upload status for gallery photos
     * Tamil: Gallery photos-ன் upload status-ஐ எடு
     * 
     * GET /api/photographer/galleries/{gallery}/photos/status
     */
    public function status(Gallery $gallery): JsonResponse
    {
        $this->authorize('viewAny', [Photo::class, $gallery]);

        $statusCounts = $gallery->photos()
            ->select('processing_status', DB::raw('count(*) as count'))
            ->groupBy('processing_status')
            ->pluck('count', 'processing_status')
            ->toArray();

        $total = array_sum($statusCounts);
        $completed = $statusCounts['completed'] ?? 0;
        $pending = ($statusCounts['pending'] ?? 0) + ($statusCounts['uploading'] ?? 0) + ($statusCounts['processing'] ?? 0);
        $failed = $statusCounts['failed'] ?? 0;

        return $this->success([
            'total' => $total,
            'completed' => $completed,
            'pending' => $pending,
            'failed' => $failed,
            'progress_percentage' => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
            'status_breakdown' => $statusCounts,
        ]);
    }

    /**
     * Get single photo details
     * Tamil: Single photo-ன் details-ஐ எடு
     * 
     * GET /api/photographer/photos/{photo}
     */
    public function show(Photo $photo): JsonResponse
    {
        $this->authorize('view', $photo);

        return $this->success([
            'photo' => new PhotoResource($photo),
        ]);
    }

    /**
     * Update photo metadata
     * Tamil: Photo metadata-ஐ update பண்ணு
     * 
     * PUT /api/photographer/photos/{photo}
     */
    public function update(UpdatePhotoRequest $request, Photo $photo): JsonResponse
    {
        $this->authorize('update', $photo);

        try {
            $photo->update($request->validated());

            Log::info('Photo updated', [
                'photo_id' => $photo->id,
                'photographer_id' => auth()->id(),
            ]);

            return $this->success([
                'photo' => new PhotoResource($photo->fresh()),
            ], 'Photo updated successfully');

        } catch (\Exception $e) {
            Log::error('Failed to update photo', [
                'photo_id' => $photo->id,
                'error' => $e->getMessage(),
            ]);

            return $this->error('Failed to update photo', 500);
        }
    }

    /**
     * Delete photo
     * Tamil: Photo-ஐ delete பண்ணு (DB + Google Drive)
     * 
     * DELETE /api/photographer/photos/{photo}
     */
    public function destroy(Photo $photo): JsonResponse
    {
        $this->authorize('delete', $photo);

        try {
            DB::beginTransaction();

            // Delete from Google Drive if file ID exists
            // Tamil: Google Drive-லிருந்து delete பண்ணு
            if ($photo->provider_file_id) {
                try {
                    $driveService = app(\App\Services\GoogleDriveService::class);
                    $driveService->deleteFile(auth()->id(), $photo->provider_file_id);
                } catch (\Exception $e) {
                    Log::warning('Failed to delete file from Google Drive', [
                        'photo_id' => $photo->id,
                        'file_id' => $photo->provider_file_id,
                        'error' => $e->getMessage(),
                    ]);
                    // Continue with database deletion even if Drive deletion fails
                }
            }

            // Delete from database
            $photo->delete();

            DB::commit();

            Log::info('Photo deleted', [
                'photo_id' => $photo->id,
                'photographer_id' => auth()->id(),
            ]);

            return $this->success(null, 'Photo deleted successfully');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to delete photo', [
                'photo_id' => $photo->id,
                'error' => $e->getMessage(),
            ]);

            return $this->error('Failed to delete photo', 500);
        }
    }

    /**
     * Reorder photos in gallery
     * Tamil: Gallery-ல் photos-ஐ reorder பண்ணு
     * 
     * POST /api/photographer/galleries/{gallery}/photos/reorder
     */
    public function reorder(ReorderPhotosRequest $request, Gallery $gallery): JsonResponse
    {
        $this->authorize('reorder', [Photo::class, $gallery]);

        try {
            DB::beginTransaction();

            $photosData = $request->input('photos');

            foreach ($photosData as $photoData) {
                Photo::where('id', $photoData['id'])
                    ->where('gallery_id', $gallery->id)
                    ->update(['id' => $photoData['order']]); // Note: Adjust if you have an 'order' column
            }

            DB::commit();

            Log::info('Photos reordered', [
                'gallery_id' => $gallery->id,
                'photographer_id' => auth()->id(),
                'total_photos' => count($photosData),
            ]);

            return $this->success(null, 'Photos reordered successfully');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to reorder photos', [
                'gallery_id' => $gallery->id,
                'error' => $e->getMessage(),
            ]);

            return $this->error('Failed to reorder photos', 500);
        }
    }

    /**
     * Download photo
     * Tamil: Photo-ஐ download பண்ணு (redirect to Google Drive)
     * 
     * GET /api/photographer/photos/{photo}/download
     */
    public function download(Photo $photo): JsonResponse
    {
        $this->authorize('view', $photo);

        if (!$photo->preview_path) {
            return $this->error('Photo is not ready for download', 400);
        }

        return $this->success([
            'download_url' => $photo->preview_path,
            'filename' => $photo->original_name,
        ], 'Download link generated');
    }
}
