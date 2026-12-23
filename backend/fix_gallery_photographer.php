<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Fixing Gallery Photographer IDs\n";
echo "================================\n\n";

// Get all galleries
$galleries = App\Models\Gallery::all();

foreach ($galleries as $gallery) {
    echo "Gallery {$gallery->id}: {$gallery->title}\n";
    echo "  Current photographer_id: " . ($gallery->photographer_id ?? 'NULL') . "\n";
    echo "  Project ID: " . ($gallery->project_id ?? 'NULL') . "\n";
    
    if ($gallery->project_id) {
        $project = $gallery->project;
        if ($project && $project->photographer_id) {
            if (!$gallery->photographer_id) {
                $gallery->photographer_id = $project->photographer_id;
                $gallery->save();
                echo "  ✓ Fixed! Set photographer_id to {$project->photographer_id}\n";
            } else {
                echo "  ✓ Already has photographer_id\n";
            }
        } else {
            echo "  ✗ Project has no photographer_id\n";
        }
    } else {
        echo "  ✗ No project_id\n";
        // Set to first photographer
        $photographer = App\Models\User::where('role', 'photographer')->first();
        if ($photographer) {
            $gallery->photographer_id = $photographer->id;
            $gallery->save();
            echo "  ✓ Fixed! Set photographer_id to {$photographer->id} (default)\n";
        }
    }
    
    echo "\n";
}

echo "================================\n";
echo "Done!\n";
