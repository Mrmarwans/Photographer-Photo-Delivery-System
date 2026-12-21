<?php

/**
 * Queue Fix Testing Script
 * Run: php test-queue-fix.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Photo;
use App\Models\Gallery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

echo "=== Queue Fix Verification Test ===\n\n";

// Test 1: Check recent photo uploads
echo "Test 1: Checking recent photo uploads...\n";
$recentPhotos = Photo::latest()->take(5)->get(['id', 'original_name', 'processing_status', 'provider_file_id', 'created_at']);

if ($recentPhotos->isEmpty()) {
    echo "  ⚠️  No photos found in database\n";
} else {
    echo "  Recent photos:\n";
    foreach ($recentPhotos as $photo) {
        $status = match($photo->processing_status) {
            'completed' => '✅',
            'failed' => '❌',
            'pending' => '⏳',
            'uploading' => '⬆️',
            'processing' => '⚙️',
            default => '❓'
        };
        $hasDriveFile = $photo->provider_file_id ? '📁' : '❌';
        echo "    {$status} Photo #{$photo->id}: {$photo->original_name}\n";
        echo "       Status: {$photo->processing_status} | Drive File: {$hasDriveFile}\n";
    }
}
echo "\n";

// Test 2: Check status distribution
echo "Test 2: Status distribution...\n";
$statusCounts = Photo::select('processing_status', DB::raw('count(*) as count'))
    ->groupBy('processing_status')
    ->pluck('count', 'processing_status')
    ->toArray();

foreach ($statusCounts as $status => $count) {
    echo "  - {$status}: {$count} photos\n";
}
echo "\n";

// Test 3: Check for photos with Drive files but failed status (potential issue)
echo "Test 3: Checking for inconsistent states...\n";
$inconsistent = Photo::where('processing_status', 'failed')
    ->whereNotNull('provider_file_id')
    ->count();

if ($inconsistent > 0) {
    echo "  ⚠️  Found {$inconsistent} photos marked as failed but have Drive file IDs\n";
    echo "     (These files were uploaded but metadata fetch failed)\n";
} else {
    echo "  ✅ No inconsistent states found\n";
}
echo "\n";

// Test 4: Check pending jobs
echo "Test 4: Checking queue status...\n";
$pendingJobs = DB::table('jobs')->where('queue', 'photo-uploads')->count();
$failedJobs = DB::table('failed_jobs')->count();

echo "  - Pending jobs: {$pendingJobs}\n";
echo "  - Failed jobs: {$failedJobs}\n";
echo "\n";

// Test 5: Check temp files
echo "Test 5: Checking temporary files...\n";
$tempFiles = Storage::allFiles('temp/photos');
$tempCount = count($tempFiles);

echo "  - Temporary files in storage: {$tempCount}\n";
if ($tempCount > 0) {
    echo "  ⚠️  Temp files exist - may be from pending uploads\n";
    // Show first 3
    $show = array_slice($tempFiles, 0, 3);
    foreach ($show as $file) {
        $size = Storage::size($file);
        echo "     - {$file} (" . round($size/1024/1024, 2) . " MB)\n";
    }
}
echo "\n";

// Test 6: Check for photos missing temp files
echo "Test 6: Checking for photos with missing temp files...\n";
$pendingPhotos = Photo::whereIn('processing_status', ['pending', 'uploading'])->get();
$missingFiles = 0;

foreach ($pendingPhotos as $photo) {
    // We can't check exact temp path without job data, but we can count them
    $missingFiles++;
}

if ($missingFiles > 0) {
    echo "  ⚠️  {$missingFiles} photos in pending/uploading state\n";
    echo "     (These may need manual intervention if temp files are missing)\n";
} else {
    echo "  ✅ No pending photos found\n";
}
echo "\n";

// Test 7: Success rate calculation
echo "Test 7: Calculating success rate...\n";
$total = Photo::count();
$completed = Photo::where('processing_status', 'completed')->count();
$failed = Photo::where('processing_status', 'failed')->count();
$pending = Photo::whereIn('processing_status', ['pending', 'uploading', 'processing'])->count();

if ($total > 0) {
    $successRate = round(($completed / $total) * 100, 2);
    $failureRate = round(($failed / $total) * 100, 2);
    
    echo "  - Total photos: {$total}\n";
    echo "  - Completed: {$completed} ({$successRate}%)\n";
    echo "  - Failed: {$failed} ({$failureRate}%)\n";
    echo "  - Pending: {$pending}\n";
    
    if ($successRate >= 90) {
        echo "  ✅ Success rate is good!\n";
    } elseif ($successRate >= 70) {
        echo "  ⚠️  Success rate is acceptable but could be better\n";
    } else {
        echo "  ❌ Success rate is poor - queue fix may not be working\n";
    }
} else {
    echo "  ⚠️  No photos to calculate success rate\n";
}
echo "\n";

// Summary
echo "=== Summary ===\n";
echo "1. Upload fresh photos via Postman to test the fix\n";
echo "2. Monitor queue worker terminal for 'Processed' messages\n";
echo "3. Check status endpoint: GET /api/photographer/galleries/{id}/photos/status\n";
echo "4. Verify photos appear in Google Drive\n";
echo "5. Re-run this script to verify success rate improves\n\n";

echo "Expected after fix:\n";
echo "  - Photos should complete successfully\n";
echo "  - Retries should work (temp files preserved)\n";
echo "  - No duplicate Drive files\n";
echo "  - Success rate > 90%\n";
