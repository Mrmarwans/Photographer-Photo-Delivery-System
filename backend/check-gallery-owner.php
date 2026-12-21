<?php

// Check gallery ownership for debugging
// Run: php check-gallery-owner.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Gallery;
use App\Models\User;

echo "=== Gallery Ownership Check ===\n\n";

// Get gallery ID from command line or use default
$galleryId = $argv[1] ?? 5;

echo "Checking Gallery ID: {$galleryId}\n\n";

// Get gallery
$gallery = Gallery::with('project.photographer')->find($galleryId);

if (!$gallery) {
    echo "❌ Gallery not found!\n";
    echo "Available galleries:\n";
    Gallery::with('project')->get()->each(function($g) {
        echo "  - Gallery #{$g->id}: {$g->title} (Project: {$g->project->name})\n";
    });
    exit(1);
}

echo "✅ Gallery found!\n";
echo "  - ID: {$gallery->id}\n";
echo "  - Title: {$gallery->title}\n";
echo "  - Project ID: {$gallery->project_id}\n";
echo "  - Project Name: {$gallery->project->name}\n";
echo "  - Project Owner (photographer_id): {$gallery->project->photographer_id}\n\n";

// Check if gallery has Drive folder
if ($gallery->driveFolder) {
    echo "✅ Drive folder exists\n";
    echo "  - Folder ID: {$gallery->driveFolder->drive_folder_id}\n";
    echo "  - Folder Name: {$gallery->driveFolder->folder_name}\n\n";
} else {
    echo "❌ No Drive folder! You need to create the gallery first.\n\n";
}

// List all photographers
echo "Available photographers:\n";
User::where('role', 'photographer')->get()->each(function($user) {
    echo "  - User #{$user->id}: {$user->name} ({$user->email})\n";
});

echo "\n";
echo "To fix authorization issue:\n";
echo "1. Make sure you're logged in as User #{$gallery->project->photographer_id}\n";
echo "2. Or change the gallery URL to a gallery you own\n";
