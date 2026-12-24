<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Download Setup\n";
echo "=====================\n\n";

// Check gallery 2
$gallery = App\Models\Gallery::find(2);
if ($gallery) {
    echo "✓ Gallery 2 exists: {$gallery->title}\n";
    echo "  Status: {$gallery->status}\n";
    echo "  Allow downloads: " . ($gallery->allow_downloads ? 'Yes' : 'No') . "\n";
} else {
    echo "✗ Gallery 2 not found\n";
    exit(1);
}

// Check photos in gallery 2
$photos = App\Models\Photo::where('gallery_id', 2)->get();
echo "\n✓ Photos in gallery 2: " . $photos->count() . "\n";

if ($photos->count() > 0) {
    $firstPhoto = $photos->first();
    echo "\nFirst Photo:\n";
    echo "  ID: {$firstPhoto->id}\n";
    echo "  Filename: {$firstPhoto->original_name}\n";
    echo "  Status: {$firstPhoto->processing_status}\n";
    echo "  Has Drive ID: " . (!empty($firstPhoto->provider_file_id) ? 'Yes' : 'No') . "\n";
    
    // Check how many are completed
    $completedCount = $photos->where('processing_status', 'completed')->count();
    echo "\n✓ Completed photos: {$completedCount}\n";
    
    if ($completedCount === 0) {
        echo "\n⚠️  WARNING: No photos are completed!\n";
        echo "   Photos need processing_status='completed' to download\n";
    }
}

// Check customer access
$customer = App\Models\Customer::find(3);
if ($customer) {
    echo "\n✓ Customer 3 exists: {$customer->name}\n";
    
    $access = DB::table('gallery_access')
        ->where('customer_id', 3)
        ->where('gallery_id', 2)
        ->first();
    
    if ($access) {
        echo "✓ Has access to gallery 2\n";
        echo "  Status: {$access->status}\n";
    } else {
        echo "✗ No access record for gallery 2\n";
    }
}

echo "\n=====================\n";
echo "Test Complete\n";
