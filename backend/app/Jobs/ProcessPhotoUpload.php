<?php

namespace App\Jobs;

use App\Models\Photo;
use App\Services\GoogleDriveService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessPhotoUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The maximum number of seconds the job can run.
     */
    public $timeout = 300;

    /**
     * Delete the job if its models no longer exist.
     */
    public $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Photo $photo,
        public string $tempFilePath,
        public string $galleryFolderId,
        public int $photographerId
    ) {}

    /**
     * Execute the job.
     * Tamil: Photo-ஐ Google Drive-க்கு upload பண்ணும் background job
     */
    public function handle(GoogleDriveService $driveService): void
    {
        $attemptNumber = $this->attempts();
        
        Log::info('Photo upload attempt started', [
            'photo_id' => $this->photo->id,
            'gallery_id' => $this->photo->gallery_id,
            'photographer_id' => $this->photographerId,
            'attempt' => $attemptNumber,
            'max_attempts' => $this->tries,
            'has_drive_file_id' => !empty($this->photo->provider_file_id),
        ]);

        try {
            // Validate temporary file exists
            $realPath = Storage::path($this->tempFilePath);
            if (!Storage::exists($this->tempFilePath) || !file_exists($realPath)) {
                throw new \RuntimeException(
                    "Temporary file not found: {$this->tempFilePath}. " .
                    "File may have been deleted prematurely or upload request timed out."
                );
            }

            // Check if file already uploaded to Drive (idempotency protection)
            if (!empty($this->photo->provider_file_id)) {
                Log::info('Photo already uploaded to Drive, skipping upload step', [
                    'photo_id' => $this->photo->id,
                    'drive_file_id' => $this->photo->provider_file_id,
                    'stage' => 'duplicate_prevention',
                ]);
                
                // File already in Drive, just fetch/update metadata
                $driveFileId = $this->photo->provider_file_id;
            } else {
                // Update status to uploading
                $this->photo->update(['processing_status' => 'uploading']);

                Log::info('Uploading photo to Google Drive', [
                    'photo_id' => $this->photo->id,
                    'stage' => 'drive_upload',
                    'attempt' => $attemptNumber,
                ]);

                // Upload file to Google Drive
                $driveFileData = $driveService->uploadPhotoToGallery(
                    $this->photographerId,
                    $this->galleryFolderId,
                    $this->tempFilePath,
                    $this->photo->original_name
                );

                $driveFileId = $driveFileData['file_id'];

                // Save Drive file ID immediately (for idempotency)
                $this->photo->update([
                    'provider_file_id' => $driveFileId,
                    'preview_path' => $driveFileData['web_view_link'],
                    'thumbnail_path' => $driveFileData['thumbnail_link'],
                ]);

                Log::info('Photo uploaded to Google Drive successfully', [
                    'photo_id' => $this->photo->id,
                    'drive_file_id' => $driveFileId,
                    'stage' => 'drive_upload_complete',
                ]);
            }

            // Update status to processing (fetching metadata)
            $this->photo->update(['processing_status' => 'processing']);

            Log::info('Fetching photo metadata from Google Drive', [
                'photo_id' => $this->photo->id,
                'drive_file_id' => $driveFileId,
                'stage' => 'metadata_fetch',
            ]);

            // Get file metadata from Drive
            $metadata = $driveService->getFileMetadata(
                $this->photographerId,
                $driveFileId
            );

            // Update photo with complete metadata
            $this->photo->update([
                'width' => $metadata['width'] ?? null,
                'height' => $metadata['height'] ?? null,
                'processing_status' => 'completed',
            ]);

            // Delete temporary file ONLY on success
            if (Storage::exists($this->tempFilePath)) {
                Storage::delete($this->tempFilePath);
                Log::info('Temporary file deleted after successful upload', [
                    'photo_id' => $this->photo->id,
                    'temp_path' => $this->tempFilePath,
                ]);
            }

            Log::info('Photo upload completed successfully', [
                'photo_id' => $this->photo->id,
                'drive_file_id' => $driveFileId,
                'attempt' => $attemptNumber,
                'final_status' => 'completed',
            ]);

        } catch (\Throwable $e) {
            // Log the error with detailed context
            Log::error('Photo upload attempt failed', [
                'photo_id' => $this->photo->id,
                'attempt' => $attemptNumber,
                'max_attempts' => $this->tries,
                'will_retry' => $attemptNumber < $this->tries,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'current_status' => $this->photo->processing_status,
                'has_drive_file_id' => !empty($this->photo->provider_file_id),
                'stage' => $this->determineFailureStage($e),
            ]);

            // DO NOT delete temp file here - needed for retries
            // DO NOT set status to 'failed' - job will retry
            // Simply re-throw to trigger Laravel's retry mechanism
            throw $e;
        }
    }

    /**
     * Handle permanent job failure (after all attempts exhausted).
     * Tamil: எல்லா retry attempts-ம் முடிஞ்சதும் final cleanup
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Photo upload job failed permanently', [
            'photo_id' => $this->photo->id,
            'photographer_id' => $this->photographerId,
            'total_attempts' => $this->tries,
            'error' => $exception->getMessage(),
            'error_type' => get_class($exception),
            'has_drive_file_id' => !empty($this->photo->provider_file_id),
            'final_status' => 'failed',
        ]);

        // Mark as permanently failed
        $this->photo->update(['processing_status' => 'failed']);

        // Delete temporary file if it still exists
        if (Storage::exists($this->tempFilePath)) {
            Storage::delete($this->tempFilePath);
            Log::info('Temporary file deleted after permanent failure', [
                'photo_id' => $this->photo->id,
                'temp_path' => $this->tempFilePath,
            ]);
        }

        // Note: If file was uploaded to Drive but metadata failed,
        // the Drive file will remain with provider_file_id saved in database
        // This prevents orphaned files in Drive
    }

    /**
     * Determine which stage the failure occurred at.
     */
    private function determineFailureStage(\Throwable $e): string
    {
        $message = $e->getMessage();
        
        if (str_contains($message, 'Temporary file not found')) {
            return 'file_validation';
        }
        
        if (str_contains($message, 'Failed to upload photo to Google Drive')) {
            return 'drive_upload';
        }
        
        if (str_contains($message, 'Failed to get file metadata')) {
            return 'metadata_fetch';
        }
        
        if ($e instanceof \Illuminate\Database\QueryException) {
            return 'database_update';
        }
        
        return 'unknown';
    }
}
