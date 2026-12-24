<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Photo;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class DownloadController extends Controller
{
    /**
     * Download a single photo from an authorized gallery
     * 
     * @param Gallery $gallery
     * @param Photo $photo
     * @param GoogleDriveService $driveService
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadPhoto(Gallery $gallery, Photo $photo, GoogleDriveService $driveService)
    {
        // Get authenticated customer
        $customer = auth()->user()->customer;

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        // Verify customer has active access to this gallery
        $hasAccess = $gallery->customers()
            ->where('customers.id', $customer->id)
            ->where('gallery_access.status', 'active')
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not found or access denied',
            ], 404);
        }

        // Verify gallery is published and not expired
        if ($gallery->status !== 'published') {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not available',
            ], 404);
        }

        if ($gallery->expires_at && $gallery->expires_at < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery has expired',
            ], 410); // 410 Gone
        }

        // Verify photo belongs to this gallery
        if ($photo->gallery_id !== $gallery->id) {
            return response()->json([
                'success' => false,
                'message' => 'Photo not found in this gallery',
            ], 404);
        }

        // Check if photo is ready for download
        if ($photo->processing_status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Photo is still processing',
            ], 425); // 425 Too Early
        }

        if (!$photo->provider_file_id) {
            return response()->json([
                'success' => false,
                'message' => 'Photo file not available',
            ], 404);
        }

        try {
            // Get photographer ID from gallery's project
            $photographerId = $gallery->project->photographer_id;

            // Download file from Google Drive to temporary location
            $tempFileName = 'download_' . $photo->id . '_' . time() . '_' . $photo->original_name;
            $tempPath = 'temp/downloads/' . $tempFileName;
            
            // Ensure temp directory exists
            if (!Storage::exists('temp/downloads')) {
                Storage::makeDirectory('temp/downloads');
            }

            Log::info('Downloading photo from Google Drive for customer', [
                'photo_id' => $photo->id,
                'gallery_id' => $gallery->id,
                'customer_id' => $customer->id,
                'drive_file_id' => $photo->provider_file_id,
            ]);

            // Download from Google Drive
            $fileContent = $driveService->downloadFile($photographerId, $photo->provider_file_id);
            Storage::put($tempPath, $fileContent);

            $fullPath = Storage::path($tempPath);

            // Log the download (optional)
            Log::info('Photo downloaded successfully', [
                'photo_id' => $photo->id,
                'customer_id' => $customer->id,
                'filename' => $photo->original_name,
            ]);

            // Return file download response and delete temp file after sending
            return response()->download(
                $fullPath,
                $photo->original_name,
                [
                    'Content-Type' => $photo->mime_type ?? 'image/jpeg',
                    'Content-Disposition' => 'attachment; filename="' . $photo->original_name . '"',
                ]
            )->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('Failed to download photo', [
                'photo_id' => $photo->id,
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to download photo from storage',
            ], 500);
        }
    }

    /**
     * Download entire gallery as ZIP file
     * 
     * @param Request $request
     * @param Gallery $gallery
     * @param GoogleDriveService $driveService
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadGallery(Request $request, Gallery $gallery, GoogleDriveService $driveService)
    {
        // Get authenticated customer
        $customer = auth()->user()->customer;

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        // Verify customer has active access to this gallery
        $hasAccess = $gallery->customers()
            ->where('customers.id', $customer->id)
            ->where('gallery_access.status', 'active')
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not found or access denied',
            ], 404);
        }

        // Verify gallery is published and not expired
        if ($gallery->status !== 'published') {
            return response()->json([
                'success' => false,
                'message' => 'Gallery not available',
            ], 404);
        }

        if ($gallery->expires_at && $gallery->expires_at < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery has expired',
            ], 410);
        }

        // Get all completed photos in gallery
        $photos = $gallery->photos()
            ->where('processing_status', 'completed')
            ->whereNotNull('provider_file_id')
            ->orderBy('id', 'asc')
            ->get();

        if ($photos->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No photos available in gallery',
            ], 404);
        }

        try {
            // Get photographer ID from gallery's project
            $photographerId = $gallery->project->photographer_id;

            // Create temporary ZIP file
            $zipFileName = $this->sanitizeFilename($gallery->title) . '_' . now()->format('YmdHis') . '.zip';
            $zipPath = storage_path('app/temp/' . $zipFileName);

            // Ensure temp directory exists
            if (!file_exists(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }

            Log::info('Creating gallery ZIP for customer', [
                'gallery_id' => $gallery->id,
                'customer_id' => $customer->id,
                'photo_count' => $photos->count(),
            ]);

            // Create ZIP archive
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not create ZIP file',
                ], 500);
            }

            // Download and add photos to ZIP
            $addedCount = 0;
            $failedCount = 0;

            foreach ($photos as $index => $photo) {
                try {
                    // Download file from Google Drive
                    $fileContent = $driveService->downloadFile($photographerId, $photo->provider_file_id);
                    
                    // Add to ZIP from string (memory efficient for sequential processing)
                    $zip->addFromString($photo->original_name, $fileContent);
                    $addedCount++;

                    Log::info('Added photo to ZIP', [
                        'photo_id' => $photo->id,
                        'filename' => $photo->original_name,
                        'progress' => ($index + 1) . '/' . $photos->count(),
                    ]);

                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('Failed to add photo to ZIP', [
                        'photo_id' => $photo->id,
                        'filename' => $photo->original_name,
                        'error' => $e->getMessage(),
                    ]);
                    // Continue with other photos
                }
            }

            $zip->close();

            if ($addedCount === 0) {
                @unlink($zipPath);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to add photos to ZIP file',
                ], 500);
            }

            Log::info('Gallery ZIP created successfully', [
                'gallery_id' => $gallery->id,
                'customer_id' => $customer->id,
                'photos_added' => $addedCount,
                'photos_failed' => $failedCount,
                'zip_size' => filesize($zipPath),
            ]);

            // Return ZIP file and delete after sending
            return response()->download($zipPath, $zipFileName, [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('Failed to create gallery ZIP', [
                'gallery_id' => $gallery->id,
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create ZIP file',
            ], 500);
        }
    }

    /**
     * Sanitize filename for safe file system use
     * 
     * @param string $filename
     * @return string
     */
    private function sanitizeFilename(string $filename): string
    {
        // Remove special characters and spaces
        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $filename);
        // Remove multiple underscores
        $filename = preg_replace('/_+/', '_', $filename);
        // Trim underscores from ends
        return trim($filename, '_');
    }

    /**
     * Proxy thumbnail image from Google Drive
     * 
     * @param Request $request
     * @param Gallery $gallery
     * @param Photo $photo
     * @param GoogleDriveService $driveService
     * @return \Illuminate\Http\Response
     */
    public function proxyThumbnail(Request $request, Gallery $gallery, Photo $photo, GoogleDriveService $driveService)
    {
        // Try to authenticate from token in query string (for <img> tags)
        $token = $request->query('token');
        
        if ($token) {
            // Validate token manually
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            
            if (!$accessToken) {
                return response('Unauthorized', 401);
            }
            
            // Get user from token
            $user = $accessToken->tokenable;
            $customer = $user->customer;
        } else {
            // Try normal auth
            if (!auth()->check()) {
                return response('Unauthorized', 401);
            }
            
            $customer = auth()->user()->customer;
        }

        if (!$customer) {
            return response('Unauthorized', 401);
        }

        // Verify customer has active access to this gallery
        $hasAccess = $gallery->customers()
            ->where('customers.id', $customer->id)
            ->where('gallery_access.status', 'active')
            ->exists();

        if (!$hasAccess) {
            return response('Not Found', 404);
        }

        // Verify gallery is published and not expired
        if ($gallery->status !== 'published') {
            return response('Not Found', 404);
        }

        if ($gallery->expires_at && $gallery->expires_at < now()) {
            return response('Gone', 410);
        }

        // Verify photo belongs to this gallery
        if ($photo->gallery_id !== $gallery->id) {
            return response('Not Found', 404);
        }

        if (!$photo->provider_file_id) {
            return response('Not Found', 404);
        }

        try {
            // Get photographer ID from gallery's project
            $photographerId = $gallery->project->photographer_id;

            // Download thumbnail from Google Drive
            $fileContent = $driveService->downloadFile($photographerId, $photo->provider_file_id);

            // Return image with proper headers
            return response($fileContent, 200)
                ->header('Content-Type', $photo->mime_type ?? 'image/jpeg')
                ->header('Cache-Control', 'public, max-age=604800') // Cache for 7 days
                ->header('Content-Disposition', 'inline');

        } catch (\Exception $e) {
            Log::error('Failed to proxy thumbnail', [
                'photo_id' => $photo->id,
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);

            return response('Server Error', 500);
        }
    }
}
