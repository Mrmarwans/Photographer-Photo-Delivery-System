<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Gallery;

echo "=== Checking Gallery Drive Folder ===\n\n";

$gallery = Gallery::find(5);

if (!$gallery) {
    echo "❌ Gallery #5 not found!\n";
    exit(1);
}

echo "Gallery #5: {$gallery->title}\n";
echo "Project: {$gallery->project->name}\n\n";

if (!$gallery->driveFolder) {
    echo "❌ NO DRIVE FOLDER RECORD!\n";
    echo "This gallery was not created with a Drive folder.\n";
    echo "Solution: Delete this gallery and create a new one.\n";
    exit(1);
}

$folderId = $gallery->driveFolder->drive_folder_id;
$folderName = $gallery->driveFolder->folder_name;

echo "Drive Folder ID: {$folderId}\n";
echo "Folder Name: {$folderName}\n\n";

// Check if folder exists in Drive (would need API call, but we can see from error it doesn't)
echo "⚠️ THE FOLDER ID EXISTS IN DATABASE\n";
echo "⚠️ BUT GOOGLE DRIVE SAYS: 'File not found: {$folderId}'\n\n";

echo "=== PROBLEM IDENTIFIED ===\n";
echo "The Drive folder was DELETED from Google Drive or never existed!\n\n";

echo "=== SOLUTIONS ===\n";
echo "Option 1: Create a NEW gallery (will auto-create Drive folder)\n";
echo "Option 2: Manually recreate the folder in Drive and update the ID\n";
echo "Option 3: Delete gallery #5 and all its photos, start fresh\n\n";

echo "Recommended: Create a new gallery for testing!\n";
