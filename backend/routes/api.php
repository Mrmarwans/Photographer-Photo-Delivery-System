<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Photographer\CustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::prefix('auth')->group(function () {
    // Photographer authentication
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    // Customer OTP authentication (Phase 10)
    // Route::post('/customer/request-otp', [CustomerAuthController::class, 'requestOtp']);
    // Route::post('/customer/verify-otp', [CustomerAuthController::class, 'verifyOtp']);
});

// Authenticated routes (both photographer and customer)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

// Photographer protected routes
Route::prefix('photographer')->middleware(['auth:sanctum', 'photographer'])->group(function () {
    // Customer management (Phase 5)
    Route::apiResource('customers', CustomerController::class);
    
    // Project management (Phase 6)
    // Route::post('/logout', [AuthController::class, 'logout']);
    // Route::get('/me', [AuthController::class, 'me']);
    
    // Customer management (Phase 5)
    // Route::apiResource('customers', CustomerController::class);
    
    // Project management (Phase 6)
    // Route::apiResource('projects', ProjectController::class);
    
    // Google Drive integration (Phase 7)
    // Route::prefix('google-drive')->group(function () {
    //     Route::get('/connect', [GoogleDriveController::class, 'initiateConnection']);
    //     Route::get('/callback', [GoogleDriveController::class, 'handleCallback']);
    //     Route::get('/status', [GoogleDriveController::class, 'connectionStatus']);
    //     Route::delete('/disconnect', [GoogleDriveController::class, 'disconnect']);
    // });
    
    // Gallery management (Phase 8)
    // Route::apiResource('galleries', GalleryController::class);
    // Route::post('/galleries/{gallery}/publish', [GalleryController::class, 'publish']);
    // Route::post('/galleries/{gallery}/unpublish', [GalleryController::class, 'unpublish']);
    
    // Photo upload and management (Phase 9)
    // Route::prefix('galleries/{gallery}/photos')->group(function () {
    //     Route::get('/', [PhotoController::class, 'index']);
    //     Route::post('/upload', [PhotoController::class, 'upload']);
    //     Route::get('/{photo}', [PhotoController::class, 'show']);
    //     Route::delete('/{photo}', [PhotoController::class, 'destroy']);
    //     Route::get('/status', [PhotoController::class, 'uploadStatus']);
    // });
    
    // Gallery access management
    // Route::prefix('galleries/{gallery}/access')->group(function () {
    //     Route::get('/', [GalleryAccessController::class, 'index']);
    //     Route::post('/grant', [GalleryAccessController::class, 'grant']);
    //     Route::post('/revoke', [GalleryAccessController::class, 'revoke']);
    // });
    
    // Gallery invitations
    // Route::post('/galleries/{gallery}/invite', [GalleryInvitationController::class, 'send']);
    
    // Gallery activity logs
    // Route::get('/galleries/{gallery}/activity', [GalleryActivityController::class, 'index']);
});

// Customer protected routes
Route::prefix('customer')->middleware(['auth:sanctum', 'customer'])->group(function () {
    // Customer authentication (Phase 10)
    // Route::post('/logout', [CustomerAuthController::class, 'logout']);
    // Route::get('/me', [CustomerAuthController::class, 'me']);
    
    // Customer gallery access (Phase 11)
    // Route::get('/galleries', [CustomerGalleryController::class, 'index']);
    // Route::get('/galleries/{gallery}', [CustomerGalleryController::class, 'show']);
    // Route::get('/galleries/{gallery}/photos', [CustomerGalleryController::class, 'photos']);
    
    // Photo downloads (Phase 12)
    // Route::get('/galleries/{gallery}/photos/{photo}/download', [CustomerDownloadController::class, 'downloadPhoto']);
    // Route::get('/galleries/{gallery}/download-zip', [CustomerDownloadController::class, 'downloadGallery']);
});

// Health check
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is running',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Test API Response Trait
Route::get('/test-response', function () {
    return (new class {
        use App\Traits\ApiResponse;
        
        public function test() {
            return $this->successResponse(
                ['test' => 'data', 'models' => 10],
                'API Response Trait is working'
            );
        }
    })->test();
});
