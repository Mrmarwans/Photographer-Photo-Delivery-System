<?php

// Clear all failed photo uploads
// Run: php clear-failed-uploads.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Photo;
use Illuminate\Support\Facades\DB;

echo "=== Clearing Failed Photo Uploads ===\n\n";

// Count failed photos
$failedCount = Photo::where('processing_status', 'failed')->count();
$pendingCount = Photo::where('processing_status', 'pending')->count();

echo "Found:\n";
echo "  - Failed photos: {$failedCount}\n";
echo "  - Pending photos: {$pendingCount}\n\n";

if ($failedCount + $pendingCount == 0) {
    echo "✅ No failed or pending photos to clean up!\n";
    exit(0);
}

echo "Deleting failed and pending photos (temp files are gone anyway)...\n";

// Delete failed and pending photos
$deleted = Photo::whereIn('processing_status', ['failed', 'pending'])->delete();

echo "✅ Deleted {$deleted} photos\n\n";

// Clear failed jobs queue
echo "Clearing failed jobs from queue...\n";
$deletedJobs = DB::table('jobs')->delete();
echo "✅ Deleted {$deletedJobs} pending jobs\n\n";

$deletedFailedJobs = DB::table('failed_jobs')->delete();
echo "✅ Deleted {$deletedFailedJobs} failed jobs\n\n";

echo "=== Cleanup Complete! ===\n";
echo "\nNow you can upload photos again in Postman.\n";
echo "The queue worker will process them successfully!\n";
