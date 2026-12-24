<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== FIXING GALLERY ACCESS ===\n\n";

// Get the actual customer
$user = App\Models\User::where('email', 'marwanrj310@gmail.com')->first();
$customer = App\Models\Customer::where('user_id', $user->id)->first();

echo "Customer ID: {$customer->id}\n";
echo "Customer Name: {$user->name}\n";
echo "Customer Email: {$user->email}\n\n";

// Get all published galleries
$galleries = App\Models\Gallery::where('status', 'published')->get();

echo "Creating access for {$galleries->count()} published galleries...\n\n";

foreach ($galleries as $gallery) {
    $access = App\Models\GalleryAccess::firstOrCreate(
        [
            'gallery_id' => $gallery->id,
            'customer_id' => $customer->id
        ],
        [
            'status' => 'active',
            'granted_at' => now()
        ]
    );
    
    if ($access->wasRecentlyCreated) {
        echo "✅ Created access for: {$gallery->title} (Gallery ID: {$gallery->id})\n";
    } else {
        echo "✅ Already exists: {$gallery->title} (Gallery ID: {$gallery->id})\n";
    }
}

echo "\n=== VERIFICATION ===\n";

$accessCount = App\Models\GalleryAccess::where('customer_id', $customer->id)
    ->where('status', 'active')
    ->count();

echo "Total active gallery access records: {$accessCount}\n";

echo "\n🎉 Gallery access fixed!\n";
echo "\nNow test again:\n";
echo "1. Refresh the dashboard in browser\n";
echo "2. You should see {$accessCount} galleries\n";
