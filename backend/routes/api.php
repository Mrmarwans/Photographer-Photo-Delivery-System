<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\DownloadController as CustomerDownloadController;
use App\Http\Controllers\Customer\GalleryController as CustomerGalleryController;
use App\Http\Controllers\Photographer\CustomerController;
use App\Http\Controllers\Photographer\GalleryController;
use App\Http\Controllers\Photographer\GoogleDriveController;
use App\Http\Controllers\Photographer\PhotoController;
use App\Http\Controllers\Photographer\ProjectController;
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
    Route::post('/login', [AuthController::class, 'login']);
});

// Customer OTP authentication (Phase 10)
Route::prefix('customer/auth')->group(function () {
    Route::post('/request-otp', [CustomerAuthController::class, 'requestOtp'])
        ->middleware(['throttle:5,1']); // 5 requests per minute
    Route::post('/verify-otp', [CustomerAuthController::class, 'verifyOtp'])
        ->middleware(['throttle:10,1']); // 10 requests per minute
    Route::post('/resend-otp', [CustomerAuthController::class, 'resendOtp'])
        ->middleware(['throttle:3,1']); // 3 requests per minute
});

// Google Drive OAuth callback (public endpoint - Google redirects here via browser)
// Tamil: Browser redirect-ல் bearer token அனுப்ப முடியாது, so public route
// Security: Uses encrypted state parameter to identify photographer
Route::get('/photographer/google-drive/callback', [GoogleDriveController::class, 'handleCallback'])
    ->middleware(['throttle:20,1']); // Rate limit: 20 requests per minute (higher than connect)

// Authenticated routes (both photographer and customer)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/sign-out', [AuthController::class, 'logout']); // Alias for logout
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

// Photographer protected routes
Route::prefix('photographer')->middleware(['auth:sanctum', 'photographer'])->group(function () {
    // Customer management (Phase 5)
    Route::apiResource('customers', CustomerController::class);
    
    // Project management (Phase 6)
    Route::apiResource('projects', ProjectController::class);
    
    // Google Drive integration (Phase 7)
    // Tamil: Google Drive connection management 
    Route::prefix('google-drive')->group(function () {
        Route::get('/connect', [GoogleDriveController::class, 'initiateConnection'])
            ->middleware(['throttle:10,1']); // Rate limit: 10 requests per minute
        // Note: /callback is public route (defined above) - Google redirects browser there
        Route::get('/status', [GoogleDriveController::class, 'connectionStatus']);
        Route::delete('/disconnect', [GoogleDriveController::class, 'disconnect']);
    });
    
    // Gallery management (Phase 8)
    // Tamil: Gallery CRUD operations + publish/unpublish
    Route::apiResource('galleries', GalleryController::class);
    Route::post('/galleries/{gallery}/publish', [GalleryController::class, 'publish']);
    Route::post('/galleries/{gallery}/unpublish', [GalleryController::class, 'unpublish']);
    
    // Photo upload and management (Phase 9)
    // Tamil: Photo CRUD operations with high-performance queue-based upload (1-300 photos)
    Route::prefix('galleries/{gallery}/photos')->group(function () {
        Route::get('/', [PhotoController::class, 'index'])->name('photographer.photos.index');
        Route::post('/', [PhotoController::class, 'store'])->name('photographer.photos.store')
            ->middleware(['throttle:60,1']); // Max 60 uploads per minute (testing)
        Route::get('/status', [PhotoController::class, 'status'])->name('photographer.photos.status');
        Route::post('/reorder', [PhotoController::class, 'reorder'])->name('photographer.photos.reorder');
    });
    
    Route::prefix('photos')->group(function () {
        Route::get('/{photo}', [PhotoController::class, 'show'])->name('photographer.photos.show');
        Route::put('/{photo}', [PhotoController::class, 'update'])->name('photographer.photos.update');
        Route::delete('/{photo}', [PhotoController::class, 'destroy'])->name('photographer.photos.destroy');
        Route::get('/{photo}/download', [PhotoController::class, 'download'])->name('photographer.photos.download');
    });
    
    // Gallery access management (Phase 13)
    Route::prefix('galleries/{gallery}/access')->group(function () {
        Route::get('/', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'index']);
        Route::get('/available', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'availableCustomers']);
        Route::post('/', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'grant']);
        Route::delete('/{customer}', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'revoke']);
        Route::post('/bulk-grant', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'bulkGrant']);
        Route::post('/bulk-revoke', [\App\Http\Controllers\Photographer\GalleryAccessController::class, 'bulkRevoke']);
    });
    
    // Gallery invitations
    // Route::post('/galleries/{gallery}/invite', [GalleryInvitationController::class, 'send']);
    
    // Gallery activity logs
    // Route::get('/galleries/{gallery}/activity', [GalleryActivityController::class, 'index']);
});

// Customer protected routes
Route::prefix('customer')->middleware(['auth:sanctum', 'customer'])->group(function () {
    // Customer authentication
    Route::post('/auth/logout', [CustomerAuthController::class, 'logout']);
    Route::get('/auth/me', [CustomerAuthController::class, 'me']);
    
    // Customer gallery access (Phase 11)
    Route::get('/galleries', [CustomerGalleryController::class, 'index']);
    Route::get('/galleries/{gallery}', [CustomerGalleryController::class, 'show']);
    Route::get('/galleries/{gallery}/photos', [CustomerGalleryController::class, 'photos']);
    
    // Photo downloads (Phase 12)
    Route::get('/galleries/{gallery}/photos/{photo}/download', [CustomerDownloadController::class, 'downloadPhoto']);
    Route::get('/galleries/{gallery}/download-zip', [CustomerDownloadController::class, 'downloadGallery']);
});

// Thumbnail proxy - accepts token in query string for <img> tags
Route::get('/customer/galleries/{gallery}/photos/{photo}/thumbnail', [CustomerDownloadController::class, 'proxyThumbnail']);

// Health check
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is running',
        'timestamp' => now()->toIso8601String(),
    ]);
});
