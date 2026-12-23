<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Checking Photo Thumbnails\n";
echo "=========================\n\n";

// Check gallery 2 photos
$photos = App\Models\Photo::where('gallery_id', 2)->get();

echo "Gallery 2 has " . $photos->count() . " photos\n\n";

foreach ($photos as $photo) {
    echo "Photo ID: {$photo->id}\n";
    echo "  Filename: {$photo->original_name}\n";
    echo "  Status: {$photo->processing_status}\n";
    echo "  Has Drive ID: " . (!empty($photo->provider_file_id) ? 'Yes' : 'No') . "\n";
    echo "  thumbnail_path: " . ($photo->thumbnail_path ?? 'NULL') . "\n";
    echo "  preview_path: " . ($photo->preview_path ?? 'NULL') . "\n";
    
    // Check if paths are Google Drive links
    if ($photo->thumbnail_path) {
        if (strpos($photo->thumbnail_path, 'drive.google.com') !== false) {
            echo "  ✓ Thumbnail is Google Drive link\n";
        } else {
            echo "  ✗ Thumbnail is NOT Google Drive link\n";
        }
    }
    
    echo "\n";
}

echo "=========================\n";
echo "Analysis:\n";
echo "- Completed photos: " . $photos->where('processing_status', 'completed')->count() . "\n";
echo "- Photos with thumbnail_path: " . $photos->whereNotNull('thumbnail_path')->count() . "\n";
echo "- Photos with preview_path: " . $photos->whereNotNull('preview_path')->count() . "\n";
echo "- Photos with provider_file_id: " . $photos->whereNotNull('provider_file_id')->count() . "\n";
