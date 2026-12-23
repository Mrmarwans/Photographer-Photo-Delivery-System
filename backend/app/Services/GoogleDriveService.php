<?php

namespace App\Services;

use App\Exceptions\GoogleDriveException;
use App\Models\GoogleDriveConnection;
use App\Models\User;
use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDrive;
use Google\Service\Drive\DriveFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Google Drive Service
 * 
 * Tamil: Google Drive-உடன் communicate செய்ய உதவும் main service
 * 
 * Purpose: Handle all Google Drive API operations
 * - OAuth authentication
 * - Token management (refresh expired tokens)
 * - Folder creation
 * - File upload
 * - File listing
 */
class GoogleDriveService
{
    private GoogleClient $client;
    private ?GoogleDrive $service = null;
    private ?GoogleDriveConnection $connection = null;

    /**
     * Initialize Google Client
     * Tamil: Google client-ஐ setup பண்ணுறோம்
     */
    public function __construct()
    {
        $this->client = new GoogleClient();
        
        // Set OAuth credentials from config
        // Tamil: Config-லிருந்து credentials-ஐ set பண்ணுறோம்
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->setRedirectUri(config('services.google.redirect_uri'));
        
        // Set required scopes (permissions)
        // Tamil: நாம் கேட்கும் permissions-ஐ set பண்ணுறோம்
        $this->client->setScopes(config('services.google.scopes'));
        
        // Request refresh token
        // Tamil: Refresh token-ஐ கேட்குறோம் (நிரந்தர access-க்காக)
        $this->client->setAccessType('offline');
        
        // Force consent screen (to get refresh token every time)
        // Tamil: எப்பவும் approval screen காட்ட (refresh token கிடைக்க)
        $this->client->setPrompt('consent');
    }

    /**
     * Generate OAuth authorization URL
     * Tamil: Google-க்கு redirect பண்ண URL generate பண்ணுறோம்
     * 
     * @param int $photographerId Photographer ID to encode in state
     * @return string Authorization URL
     */
    public function getAuthorizationUrl(int $photographerId): string
    {
        // Create state parameter with encrypted photographer ID + security tokens
        // Tamil: Photographer ID + security tokens-ஐ encrypt பண்ணி state parameter-ஆ அனுப்புறோம்
        $state = encrypt([
            'photographer_id' => $photographerId,
            'timestamp' => now()->timestamp,
            'csrf_token' => \Illuminate\Support\Str::random(40), // CSRF protection
            'ip_address' => request()->ip(), // Bind to IP address
        ]);
        
        // Set state in client
        $this->client->setState($state);
        
        return $this->client->createAuthUrl();
    }
    
    /**
     * Verify and decode state parameter
     * Tamil: State parameter-ஐ verify பண்ணி photographer ID-ஐ எடுக்குறோம்
     * 
     * @param string $state Encrypted state from OAuth callback
     * @return int Photographer ID
     * @throws GoogleDriveException
     */
    public function verifyState(string $state): int
    {
        try {
            $decoded = decrypt($state);
            
            // Check if state is recent (within 5 minutes)
            // Tamil: State fresh-ஆ இருக்கான்னு check (5 mins-க்குள்)
            $timestamp = $decoded['timestamp'] ?? 0;
            if (now()->timestamp - $timestamp > 300) {
                throw GoogleDriveException::connectionFailed('OAuth state expired (5 min timeout)');
            }
            
            // Verify IP address matches (prevent session hijacking)
            // Tamil: IP address match ஆகுதான்னு check (session hijacking prevent பண்ண)
            $stateIp = $decoded['ip_address'] ?? null;
            $currentIp = request()->ip();
            
            if ($stateIp !== $currentIp) {
                Log::warning('OAuth state IP mismatch detected', [
                    'state_ip' => $stateIp,
                    'current_ip' => $currentIp,
                ]);
                throw GoogleDriveException::connectionFailed('OAuth state IP mismatch');
            }
            
            // Verify CSRF token exists (additional security layer)
            // Tamil: CSRF token இருக்கான்னு check
            if (empty($decoded['csrf_token'])) {
                throw GoogleDriveException::connectionFailed('OAuth state missing CSRF token');
            }
            
            return $decoded['photographer_id'];
        } catch (\Exception $e) {
            Log::warning('OAuth state verification failed', [
                'error' => $e->getMessage(),
            ]);
            throw GoogleDriveException::connectionFailed('Invalid OAuth state');
        }
    }

    /**
     * Exchange authorization code for tokens
     * Tamil: Authorization code-ஐ குடுத்து tokens-ஐ வாங்குறோம்
     * 
     * @param string $code Authorization code from Google
     * @return array Contains access_token, refresh_token, expires_in
     * @throws GoogleDriveException
     */
    public function exchangeCodeForTokens(string $code): array
    {
        try {
            // Exchange code for access token
            // Tamil: Code-ஐ token-ஆ மாத்துறோம்
            $token = $this->client->fetchAccessTokenWithAuthCode($code);
            
            // Check for errors
            // Tamil: Error இருக்கான்னு check பண்ணுறோம்
            if (isset($token['error'])) {
                throw GoogleDriveException::connectionFailed($token['error']);
            }
            
            return $token;
        } catch (\Exception $e) {
            Log::error('Google Drive token exchange failed', [
                'error' => $e->getMessage(),
                // Security: Don't log authorization code (sensitive data)
            ]);
            
            throw GoogleDriveException::connectionFailed($e->getMessage());
        }
    }

    /**
     * Store Google Drive connection for photographer
     * Tamil: Photographer-ன் Drive connection-ஐ database-ல் save பண்ணுறோம்
     * 
     * @param User $photographer
     * @param array $tokens Token data from Google
     * @return GoogleDriveConnection
     */
    public function storeConnection(User $photographer, array $tokens): GoogleDriveConnection
    {
        // Calculate token expiry time
        // Tamil: Token எப்போ expire ஆகும்னு calculate பண்ணுறோம்
        $expiresAt = now()->addSeconds($tokens['expires_in'] ?? 3600);
        
        // Update or create connection record
        // Tamil: Connection-ஐ update/create பண்ணுறோம்
        return GoogleDriveConnection::updateOrCreate(
            ['user_id' => $photographer->id],
            [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'] ?? null,
                'token_expires_at' => $expiresAt,
                'status' => 'active',
            ]
        );
    }

    /**
     * Load connection for photographer
     * Tamil: Photographer-ன் connection-ஐ load பண்ணுறோம்
     * 
     * @param User $photographer
     * @return self
     * @throws GoogleDriveException
     */
    public function loadConnection(User $photographer): self
    {
        // Find photographer's connection
        // Tamil: Photographer-ன் connection-ஐ database-லிருந்து எடுக்குறோம்
        $this->connection = GoogleDriveConnection::where('user_id', $photographer->id)
            ->where('status', 'active')
            ->first();
        
        if (!$this->connection) {
            throw GoogleDriveException::notConnected();
        }
        
        // Check if token expired and refresh if needed
        // Tamil: Token expire ஆச்சான்னு check பண்ணி refresh பண்ணுறோம்
        $this->refreshTokenIfNeeded();
        
        // Set access token in client
        // Tamil: Client-ல் access token-ஐ set பண்ணுறோம்
        $this->client->setAccessToken($this->connection->access_token);
        
        // Initialize Drive service
        // Tamil: Drive service-ஐ initialize பண்ணுறோம்
        $this->service = new GoogleDrive($this->client);
        
        return $this;
    }

    /**
     * Refresh access token if expired
     * Tamil: Token expire ஆச்சுன்னா refresh பண்ணுறோம்
     * 
     * @throws GoogleDriveException
     */
    private function refreshTokenIfNeeded(): void
    {
        // Check if token is expired
        // Tamil: Token expire ஆச்சான்னு check பண்ணுறோம்
        if ($this->connection->token_expires_at->isFuture()) {
            return; // Token still valid (இன்னும் valid-ஆ இருக்கு)
        }
        
        // Check if we have refresh token
        // Tamil: Refresh token இருக்கான்னு check பண்ணுறோம்
        if (!$this->connection->refresh_token) {
            throw GoogleDriveException::tokenRefreshFailed();
        }
        
        try {
            // Set refresh token in client
            // Tamil: Client-ல் refresh token-ஐ set பண்ணுறோம்
            $this->client->refreshToken($this->connection->refresh_token);
            
            // Get new access token
            // Tamil: புதிய access token-ஐ எடுக்குறோம்
            $newToken = $this->client->getAccessToken();
            
            // Update connection with new token
            // Tamil: Database-ல் புதிய token-ஐ update பண்ணுறோம்
            $this->connection->update([
                'access_token' => $newToken['access_token'],
                'token_expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3600),
            ]);
            
            Log::info('Google Drive token refreshed successfully', [
                'user_id' => $this->connection->user_id,
            ]);
        } catch (\Exception $e) {
            Log::error('Google Drive token refresh failed', [
                'user_id' => $this->connection->user_id,
                'error' => $e->getMessage(),
            ]);
            
            // Mark connection as disconnected
            // Tamil: Connection-ஐ disconnected-ஆ mark பண்ணுறோம்
            $this->connection->update(['status' => 'disconnected']);
            
            throw GoogleDriveException::tokenRefreshFailed();
        }
    }

    /**
     * Create a folder in Google Drive
     * Tamil: Google Drive-ல் folder உருவாக்குறோம்
     * 
     * @param string $folderName Name of the folder
     * @param string|null $parentFolderId Parent folder ID (null for root)
     * @return DriveFile Created folder object
     * @throws GoogleDriveException
     */
    public function createFolder(string $folderName, ?string $parentFolderId = null): DriveFile
    {
        if (!$this->service) {
            throw GoogleDriveException::notConnected();
        }
        
        try {
            // Create folder metadata
            // Tamil: Folder information-ஐ prepare பண்ணுறோம்
            $folderMetadata = new DriveFile([
                'name' => $folderName,
                'mimeType' => 'application/vnd.google-apps.folder',
            ]);
            
            // Set parent folder if provided
            // Tamil: Parent folder இருந்தா set பண்ணுறோம்
            if ($parentFolderId) {
                $folderMetadata->setParents([$parentFolderId]);
            }
            
            // Create the folder
            // Tamil: Folder-ஐ create பண்ணுறோம்
            $folder = $this->service->files->create($folderMetadata, [
                'fields' => 'id, name, webViewLink, createdTime',
            ]);
            
            Log::info('Google Drive folder created', [
                'folder_name' => $folderName,
                'folder_id' => $folder->id,
                'parent_id' => $parentFolderId,
            ]);
            
            return $folder;
        } catch (\Exception $e) {
            Log::error('Google Drive folder creation failed', [
                'folder_name' => $folderName,
                'error' => $e->getMessage(),
            ]);
            
            throw GoogleDriveException::folderCreationFailed($folderName);
        }
    }

    /**
     * Get root folder for photographer
     * Tamil: Photographer-க்கான root folder-ஐ create/get பண்ணுறோம்
     * 
     * Creates "Photographer Gallery" folder if doesn't exist
     * 
     * @return DriveFile Root folder object
     * @throws GoogleDriveException
     */
    public function getOrCreateRootFolder(): DriveFile
    {
        // Check if root folder already exists in connection
        // Tamil: Root folder already இருக்கான்னு check பண்ணுறோம்
        if ($this->connection->root_folder_id) {
            try {
                // Try to get the folder
                // Tamil: Folder-ஐ எடுக்க try பண்ணுறோம்
                return $this->service->files->get($this->connection->root_folder_id, [
                    'fields' => 'id, name, webViewLink, createdTime',
                ]);
            } catch (\Exception $e) {
                // Folder not found, create new one
                // Tamil: Folder காணல, புதுசா create பண்ணுறோம்
                Log::warning('Root folder not found, creating new one', [
                    'old_folder_id' => $this->connection->root_folder_id,
                ]);
            }
        }
        
        // Create new root folder
        // Tamil: புதிய root folder உருவாக்குறோம்
        $rootFolder = $this->createFolder('Photographer Gallery');
        
        // Save folder ID in connection
        // Tamil: Folder ID-ஐ database-ல் save பண்ணுறோம்
        $this->connection->update([
            'root_folder_id' => $rootFolder->id,
        ]);
        
        return $rootFolder;
    }

    /**
     * Create gallery folder in Google Drive
     * Tamil: Gallery-க்கான Drive folder உருவாக்குறோம்
     * 
     * Creates folder inside root folder with naming convention:
     * "Project Name - Gallery Title"
     * 
     * @param \App\Models\Gallery $gallery Gallery model
     * @return DriveFile Created folder object
     * @throws GoogleDriveException
     */
    public function createGalleryFolder(\App\Models\Gallery $gallery): DriveFile
    {
        if (!$this->service) {
            throw GoogleDriveException::notConnected();
        }
        
        // Get root folder ID
        // Tamil: Root folder ID-ஐ எடுக்குறோம்
        $rootFolder = $this->getOrCreateRootFolder();
        $rootFolderId = $rootFolder->id;
        
        // Load project relationship if not loaded
        // Tamil: Project relationship load பண்ணுறோம்
        $gallery->loadMissing('project');
        $project = $gallery->project;
        
        // Create folder name: "Project Name - Gallery Title"
        // Tamil: Folder name generate பண்ணுறோம்
        $folderName = "{$project->name} - {$gallery->title}";
        
        // Create the folder inside root folder
        // Tamil: Root folder-க்குள்ள gallery folder உருவாக்குறோம்
        $folder = $this->createFolder($folderName, $rootFolderId);
        
        // Save folder information to database
        // Tamil: Folder info-ஐ database-ல் save பண்ணுறோம்
        \App\Models\GalleryDriveFolder::create([
            'gallery_id' => $gallery->id,
            'drive_folder_id' => $folder->id,
            'folder_name' => $folder->name,
        ]);
        
        Log::info('Gallery Drive folder created', [
            'gallery_id' => $gallery->id,
            'folder_id' => $folder->id,
            'folder_name' => $folder->name,
        ]);
        
        return $folder;
    }

    /**
     * Revoke access and disconnect
     * Tamil: Access-ஐ revoke பண்ணி disconnect பண்ணுறோம்
     * 
     * @return bool Success status
     */
    public function revokeAccess(): bool
    {
        if (!$this->connection) {
            return false;
        }
        
        try {
            // Revoke token with Google
            // Tamil: Google-ல் token-ஐ revoke பண்ணுறோம்
            $this->client->revokeToken($this->connection->access_token);
            
            // Mark connection as disconnected
            // Tamil: Connection-ஐ disconnected-ஆ mark பண்ணுறோம்
            $this->connection->update(['status' => 'disconnected']);
            
            Log::info('Google Drive access revoked', [
                'user_id' => $this->connection->user_id,
            ]);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to revoke Google Drive access', [
                'user_id' => $this->connection->user_id,
                'error' => $e->getMessage(),
            ]);
            
            // Still mark as disconnected even if revoke failed
            // Tamil: Revoke fail ஆனாலும் disconnected-ஆ mark பண்ணுறோம்
            $this->connection->update(['is_connected' => false]);
            
            return false;
        }
    }

    /**
     * Get connection status
     * Tamil: Connection status-ஐ check பண்ணுறோம்
     * 
     * @return array Connection information
     */
    public function getConnectionInfo(): array
    {
        if (!$this->connection) {
            return [
                'is_connected' => false,
                'message' => 'Google Drive is not connected',
            ];
        }
        
        return [
            'is_connected' => $this->connection->status === 'active',
            'connected_at' => $this->connection->created_at->toIso8601String(),
            'token_expires_at' => $this->connection->token_expires_at->toIso8601String(),
            'has_root_folder' => !is_null($this->connection->root_folder_id),
            'root_folder_id' => $this->connection->root_folder_id,
        ];
    }

    /**
     * Upload a photo to gallery's Google Drive folder
     * Tamil: Photo-ஐ gallery-ன் Drive folder-ல் upload பண்ணு
     * 
     * @param int $photographerId
     * @param string $galleryFolderId - Google Drive folder ID
     * @param string $filePath - Path to temp file
     * @param string $filename - Original filename
     * @return array ['file_id', 'web_view_link', 'thumbnail_link', 'size', 'mime_type']
     * @throws GoogleDriveException
     */
    public function uploadPhotoToGallery(int $photographerId, string $galleryFolderId, string $filePath, string $filename): array
    {
        try {
            // Load photographer's connection
            $photographer = User::findOrFail($photographerId);
            $this->loadConnection($photographer);

            // Ensure token is valid
            $this->refreshTokenIfNeeded();

            // Create file metadata
            $fileMetadata = new DriveFile([
                'name' => $filename,
                'parents' => [$galleryFolderId],
            ]);

            // Get actual file path from Laravel storage
            $realPath = Storage::path($filePath);
            
            // Check if file exists
            if (!file_exists($realPath)) {
                throw new GoogleDriveException(
                    "Temporary file not found: {$filePath}. File may have been deleted or upload timed out."
                );
            }

            // Upload file
            $file = $this->service->files->create(
                $fileMetadata,
                [
                    'data' => file_get_contents($realPath),
                    'mimeType' => mime_content_type($realPath),
                    'uploadType' => 'multipart',
                    'fields' => 'id, name, size, mimeType, webViewLink, thumbnailLink, imageMediaMetadata',
                ]
            );

            Log::info('Photo uploaded to Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $file->id,
                'filename' => $filename,
                'gallery_folder_id' => $galleryFolderId,
            ]);

            return [
                'file_id' => $file->id,
                'web_view_link' => $file->webViewLink ?? null,
                'thumbnail_link' => $file->thumbnailLink ?? $this->getThumbnailLink($file->id),
                'size' => (int) $file->size,
                'mime_type' => $file->mimeType,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to upload photo to Google Drive', [
                'photographer_id' => $photographerId,
                'error' => $e->getMessage(),
            ]);

            throw new GoogleDriveException(
                'Failed to upload photo to Google Drive: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Get file metadata from Google Drive including image dimensions
     * Tamil: Drive file-ன் metadata-ஐ எடுத்து, image dimensions உட்பட
     * 
     * @param int $photographerId
     * @param string $fileId
     * @return array ['name', 'size', 'mime_type', 'width', 'height', 'thumbnail_link']
     * @throws GoogleDriveException
     */
    public function getFileMetadata(int $photographerId, string $fileId): array
    {
        try {
            // Load photographer's connection
            $photographer = User::findOrFail($photographerId);
            $this->loadConnection($photographer);

            // Ensure token is valid
            $this->refreshTokenIfNeeded();

            // Get file metadata with image metadata
            $file = $this->service->files->get($fileId, [
                'fields' => 'id, name, size, mimeType, webViewLink, thumbnailLink, imageMediaMetadata',
            ]);

            $imageMetadata = $file->imageMediaMetadata ?? null;

            return [
                'name' => $file->name,
                'size' => (int) $file->size,
                'mime_type' => $file->mimeType,
                'width' => $imageMetadata->width ?? null,
                'height' => $imageMetadata->height ?? null,
                'thumbnail_link' => $file->thumbnailLink ?? $this->getThumbnailLink($fileId),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to get file metadata from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);

            throw new GoogleDriveException(
                'Failed to get file metadata: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Delete a file from Google Drive
     * Tamil: Drive-லிருந்து file-ஐ delete பண்ணு
     * 
     * @param int $photographerId
     * @param string $fileId
     * @return bool
     * @throws GoogleDriveException
     */
    public function deleteFile(int $photographerId, string $fileId): bool
    {
        try {
            // Load photographer's connection
            $photographer = User::findOrFail($photographerId);
            $this->loadConnection($photographer);

            // Ensure token is valid
            $this->refreshTokenIfNeeded();

            // Delete file from Drive
            $this->service->files->delete($fileId);

            Log::info('File deleted from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to delete file from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);

            throw new GoogleDriveException(
                'Failed to delete file: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Generate thumbnail URL for a Drive file
     * Tamil: Drive file-க்கு thumbnail URL generate பண்ணு
     * 
     * @param string $fileId
     * @param int $size - Thumbnail size (default 400px)
     * @return string
     */
    public function getThumbnailLink(string $fileId, int $size = 400): string
    {
        return "https://drive.google.com/thumbnail?id={$fileId}&sz=s{$size}";
    }

    /**
     * Batch upload multiple photos to Google Drive (High-performance)
     * Tamil: Multiple photos-ஐ ஒரே நேரத்தில் upload பண்ணு (10x faster!)
     * 
     * @param int $photographerId
     * @param string $galleryFolderId
     * @param array $files - Array of ['file_path' => path, 'filename' => name]
     * @return array - Results for each file
     * @throws GoogleDriveException
     */
    public function batchUploadPhotos(int $photographerId, string $galleryFolderId, array $files): array
    {
        try {
            // Load photographer's connection
            $photographer = User::findOrFail($photographerId);
            $this->loadConnection($photographer);

            // Ensure token is valid
            $this->refreshTokenIfNeeded();

            // Google Drive Batch API supports up to 100 requests per batch
            $results = [];
            $chunks = array_chunk($files, 100);

            foreach ($chunks as $chunk) {
                $batch = $this->service->createBatch();

                foreach ($chunk as $index => $fileData) {
                    $realPath = Storage::path($fileData['file_path']);
                    
                    $fileMetadata = new DriveFile([
                        'name' => $fileData['filename'],
                        'parents' => [$galleryFolderId],
                    ]);

                    $request = $this->service->files->create(
                        $fileMetadata,
                        [
                            'data' => file_get_contents($realPath),
                            'mimeType' => mime_content_type($realPath),
                            'uploadType' => 'multipart',
                            'fields' => 'id, name, size, mimeType, webViewLink, thumbnailLink',
                        ]
                    );

                    $batch->add($request, 'file-' . $index);
                }

                // Execute batch upload
                $batchResults = $batch->execute();

                // Process results
                foreach ($batchResults as $key => $file) {
                    if ($file instanceof DriveFile) {
                        $results[] = [
                            'success' => true,
                            'file_id' => $file->id,
                            'web_view_link' => $file->webViewLink ?? null,
                            'thumbnail_link' => $file->thumbnailLink ?? $this->getThumbnailLink($file->id),
                            'size' => (int) $file->size,
                            'mime_type' => $file->mimeType,
                        ];
                    } else {
                        $results[] = [
                            'success' => false,
                            'error' => 'Upload failed',
                        ];
                    }
                }
            }

            Log::info('Batch photo upload completed', [
                'photographer_id' => $photographerId,
                'total_files' => count($files),
                'successful' => count(array_filter($results, fn($r) => $r['success'] ?? false)),
            ]);

            return $results;

        } catch (\Exception $e) {
            Log::error('Batch upload failed', [
                'photographer_id' => $photographerId,
                'error' => $e->getMessage(),
            ]);

            throw new GoogleDriveException(
                'Batch upload failed: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Download a file from Google Drive
     * Tamil: Google Drive-லிருந்து file-ஐ download பண்ணு
     * 
     * @param int $photographerId - Owner of the Drive connection
     * @param string $fileId - Google Drive file ID
     * @return string - File content as binary string
     * @throws GoogleDriveException
     */
    public function downloadFile(int $photographerId, string $fileId): string
    {
        try {
            // Load photographer's connection
            $photographer = User::findOrFail($photographerId);
            $this->loadConnection($photographer);

            // Ensure token is valid
            $this->refreshTokenIfNeeded();

            Log::info('Downloading file from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
            ]);

            // Download file content
            $response = $this->service->files->get($fileId, [
                'alt' => 'media',
            ]);

            $content = $response->getBody()->getContents();

            Log::info('File downloaded from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
                'size_bytes' => strlen($content),
            ]);

            return $content;

        } catch (\Exception $e) {
            Log::error('Failed to download file from Google Drive', [
                'photographer_id' => $photographerId,
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);

            throw new GoogleDriveException(
                'Failed to download file: ' . $e->getMessage(),
                previous: $e
            );
        }
    }
}
