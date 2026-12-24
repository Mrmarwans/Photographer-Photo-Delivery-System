<?php

namespace App\Http\Controllers\Photographer;

use App\Exceptions\GoogleDriveException;
use App\Http\Controllers\Controller;
use App\Services\GoogleDriveService;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


/**
 * Google Drive Controller
 * 
 * Tamil: Google Drive OAuth connection-ஐ manage செய்யும் controller
 * 
 * Handles:
 * - Initiating OAuth connection
 * - Handling OAuth callback
 * - Checking connection status
 * - Disconnecting Drive
 */
class GoogleDriveController extends Controller
{
    use ApiResponse, AuthorizesRequests;

    private GoogleDriveService $driveService;

    public function __construct(GoogleDriveService $driveService)
    {
        $this->driveService = $driveService;
    }

    /**
     * Initiate Google Drive connection
     * Tamil: Google Drive connection start பண்ணுறோம்
     * 
     * GET /api/photographer/google-drive/connect
     * 
     * Returns authorization URL to redirect user to Google
     * State parameter includes encrypted photographer ID
     * 
     * @return JsonResponse
     */
    public function initiateConnection(): JsonResponse
    {
        try {
            // Generate Google OAuth URL with photographer ID in state
            // Tamil: Photographer ID-உடன் Google login URL-ஐ generate பண்ணுறோம்
            $authUrl = $this->driveService->getAuthorizationUrl(auth()->id());
            
            return $this->success([
                'authorization_url' => $authUrl,
                'message' => 'Redirect user to this URL to authorize Google Drive access',
            ], 'Authorization URL generated successfully');
        } catch (\Exception $e) {
            Log::error('Failed to generate Google Drive auth URL', [
                'photographer_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            
            return $this->error(
                'Failed to initiate Google Drive connection',
                500
            );
        }
    }

    /**
     * Handle OAuth callback from Google
     * Tamil: Google-லிருந்து திரும்பி வரும்போது handle பண்ணுறோம்
     * 
     * GET /api/photographer/google-drive/callback?code=...&state=...
     * 
     * PUBLIC ENDPOINT - No authentication required
     * Uses encrypted state parameter to identify photographer
     * 
     * Exchanges authorization code for access tokens and stores them
     * Then redirects browser back to frontend callback page
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleCallback(Request $request)
    {
        try {
            // Validate input parameters (security: prevent large payloads)
            // Tamil: Input validation - large payloads prevent பண்ண
            $validated = $request->validate([
                'code' => 'required|string|max:500',
                'state' => 'required|string|max:1000',
                'error' => 'sometimes|string|max:200',
                'error_description' => 'sometimes|string|max:500',
            ]);
            
            $code = $validated['code'];
            $state = $validated['state'];
            
            // Check for error from Google
            // Tamil: Google-லிருந்து error வந்திருக்கான்னு check பண்ணுறோம்
            if (isset($validated['error'])) {
                $errorDescription = $validated['error_description'] ?? 'User denied access';
                
                Log::warning('Google Drive authorization denied', [
                    'error' => $validated['error'],
                    'description' => $errorDescription,
                ]);
                
                // Redirect to frontend with error
                return redirect(config('app.frontend_url') . '/studio/settings/google-drive/callback?error=' . urlencode($errorDescription));
            }
            
            // Verify state and get photographer ID
            // Tamil: State verify பண்ணி photographer ID-ஐ எடுக்குறோம்
            $photographerId = $this->driveService->verifyState($state);
            
            // Get photographer from database
            // Tamil: Database-லிருந்து photographer-ஐ எடுக்குறோம்
            $photographer = \App\Models\User::findOrFail($photographerId);
            
            // Exchange code for tokens
            // Tamil: Code-ஐ tokens-ஆ மாத்துறோம்
            $tokens = $this->driveService->exchangeCodeForTokens($code);
            
            // Store connection in database
            // Tamil: Connection-ஐ database-ல் save பண்ணுறோம்
            $connection = $this->driveService->storeConnection($photographer, $tokens);
            
            // Load connection and create root folder
            // Tamil: Connection load பண்ணி root folder உருவாக்குறோம்
            $this->driveService->loadConnection($photographer);
            $rootFolder = $this->driveService->getOrCreateRootFolder();
            
            Log::info('Google Drive connected successfully', [
                'photographer_id' => $photographerId,
                'root_folder_id' => $rootFolder->id,
            ]);
            
            // Redirect to frontend callback page with success
            return redirect(config('app.frontend_url') . '/studio/settings/google-drive/callback?success=1');
            
        } catch (GoogleDriveException $e) {
            Log::error('Google Drive callback failed', [
                'error' => $e->getMessage(),
            ]);
            
            // Redirect to frontend with error
            return redirect(config('app.frontend_url') . '/studio/settings/google-drive/callback?error=' . urlencode($e->getMessage()));
            
        } catch (\Exception $e) {
            Log::error('Google Drive callback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Redirect to frontend with error
            return redirect(config('app.frontend_url') . '/studio/settings/google-drive/callback?error=' . urlencode('Failed to complete Google Drive connection'));
        }
    }

    /**
     * Get Google Drive connection status
     * Tamil: Drive connection status-ஐ check பண்ணுறோம்
     * 
     * GET /api/photographer/google-drive/status
     * 
     * @return JsonResponse
     */
    public function connectionStatus(): JsonResponse
    {
        try {
            // Try to load connection
            // Tamil: Connection load பண்ண try பண்ணுறோம்
            $this->driveService->loadConnection(auth()->user());
            
            // Get connection info
            // Tamil: Connection information-ஐ எடுக்குறோம்
            $info = $this->driveService->getConnectionInfo();
            
            return $this->success($info, 'Connection status retrieved successfully');
        } catch (GoogleDriveException $e) {
            // Not connected
            // Tamil: Connect பண்ணல
            return $this->success([
                'is_connected' => false,
                'message' => $e->getMessage(),
            ], 'Google Drive is not connected');
        } catch (\Exception $e) {
            Log::error('Failed to get Google Drive status', [
                'photographer_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            
            return $this->error(
                'Failed to retrieve connection status',
                500
            );
        }
    }

    /**
     * Disconnect Google Drive
     * Tamil: Google Drive-ஐ disconnect பண்ணுறோம்
     * 
     * DELETE /api/photographer/google-drive/disconnect
     * 
     * @return JsonResponse
     */
    public function disconnect(): JsonResponse
    {
        try {
            // Load connection
            // Tamil: Connection-ஐ load பண்ணுறோம்
            $this->driveService->loadConnection(auth()->user());
            
            // Revoke access
            // Tamil: Access-ஐ revoke பண்ணுறோம்
            $success = $this->driveService->revokeAccess();
            
            if ($success) {
                Log::info('Google Drive disconnected', [
                    'photographer_id' => auth()->id(),
                ]);
                
                return $this->success(null, 'Google Drive disconnected successfully');
            }
            
            return $this->error('Failed to disconnect Google Drive', 500);
        } catch (GoogleDriveException $e) {
            return $this->error($e->getMessage(), $e->getCode());
        } catch (\Exception $e) {
            Log::error('Failed to disconnect Google Drive', [
                'photographer_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            
            return $this->error(
                'Failed to disconnect Google Drive',
                500
            );
        }
    }
}
