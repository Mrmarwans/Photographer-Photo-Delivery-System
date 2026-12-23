<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== DEBUGGING GALLERY ACCESS ===\n\n";

// 1. Check customer
$user = App\Models\User::where('email', 'marwanrj310@gmail.com')->first();
if (!$user) {
    echo "❌ User not found!\n";
    exit(1);
}
echo "✅ User ID: {$user->id}\n";
echo "   Name: {$user->name}\n";
echo "   Role: {$user->role}\n\n";

$customer = App\Models\Customer::where('user_id', $user->id)->first();
if (!$customer) {
    echo "❌ Customer record not found!\n";
    exit(1);
}
echo "✅ Customer ID: {$customer->id}\n\n";

// 2. Check all published galleries
echo "=== PUBLISHED GALLERIES ===\n";
$allGalleries = App\Models\Gallery::where('status', 'published')->get();
echo "Total published galleries: {$allGalleries->count()}\n";
foreach ($allGalleries as $g) {
    echo "  - ID: {$g->id}, Title: {$g->title}\n";
    echo "    Status: {$g->status}\n";
    echo "    Published at: {$g->published_at}\n";
    echo "    Expires at: " . ($g->expires_at ?: 'Never') . "\n";
}
echo "\n";

// 3. Check gallery access records
echo "=== GALLERY ACCESS RECORDS ===\n";
$accessRecords = App\Models\GalleryAccess::where('customer_id', $customer->id)->get();
echo "Total access records: {$accessRecords->count()}\n";
if ($accessRecords->count() === 0) {
    echo "❌ NO GALLERY ACCESS RECORDS FOUND!\n";
    echo "   Customer {$customer->id} has no gallery access.\n\n";
} else {
    foreach ($accessRecords as $access) {
        echo "  - Gallery ID: {$access->gallery_id}\n";
        echo "    Status: {$access->status}\n";
        echo "    Granted at: {$access->granted_at}\n";
        
        $gallery = App\Models\Gallery::find($access->gallery_id);
        if ($gallery) {
            echo "    Gallery Status: {$gallery->status}\n";
            echo "    Gallery Title: {$gallery->title}\n";
        }
    }
}
echo "\n";

// 4. Test the exact query the API uses
echo "=== TESTING API QUERY ===\n";
$galleries = App\Models\Gallery::query()
    ->whereHas('customers', function ($query) use ($customer) {
        $query->where('customers.id', $customer->id)
              ->where('gallery_access.status', 'active');
    })
    ->where('status', 'published')
    ->where(function ($query) {
        $query->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
    })
    ->get();

echo "Galleries returned by API query: {$galleries->count()}\n";

if ($galleries->count() > 0) {
    echo "✅ GALLERIES FOUND:\n";
    foreach ($galleries as $g) {
        echo "  - ID: {$g->id}, Title: {$g->title}\n";
        echo "    Photos: " . $g->photos()->count() . "\n";
    }
} else {
    echo "❌ NO GALLERIES FOUND!\n\n";
    
    echo "=== TROUBLESHOOTING ===\n";
    
    // Check without expiry filter
    $galleriesNoExpiry = App\Models\Gallery::query()
        ->whereHas('customers', function ($query) use ($customer) {
            $query->where('customers.id', $customer->id)
                  ->where('gallery_access.status', 'active');
        })
        ->where('status', 'published')
        ->get();
    
    echo "Without expiry check: {$galleriesNoExpiry->count()}\n";
    
    // Check the relationship
    $customerModel = App\Models\Customer::with('galleries')->find($customer->id);
    echo "Direct relationship count: " . $customerModel->galleries->count() . "\n";
    
    if ($customerModel->galleries->count() > 0) {
        echo "Galleries via relationship:\n";
        foreach ($customerModel->galleries as $g) {
            echo "  - {$g->title} (pivot status: {$g->pivot->status})\n";
        }
    }
}

echo "\n=== DIAGNOSIS ===\n";
if ($galleries->count() > 0) {
    echo "✅ Everything is working!\n";
} else {
    echo "Issues found:\n";
    if ($accessRecords->count() === 0) {
        echo "  ❌ No gallery access records\n";
        echo "     Solution: Run create_gallery_access.php\n";
    }
    if ($allGalleries->count() === 0) {
        echo "  ❌ No published galleries\n";
        echo "     Solution: Publish a gallery via photographer dashboard\n";
    }
}
