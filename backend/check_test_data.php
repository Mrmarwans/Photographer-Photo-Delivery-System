<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CHECKING TEST DATA ===\n\n";

// 1. Check Customer
echo "1. Customer Check:\n";
$customer = App\Models\Customer::with('user')->find(4);
if ($customer) {
    echo "✅ Customer ID: {$customer->id}\n";
    echo "✅ Name: {$customer->user->name}\n";
    echo "✅ Email: {$customer->user->email}\n";
} else {
    echo "❌ Customer not found (ID: 4)\n";
    echo "   Run: php artisan db:seed --class=CustomerGalleryTestSeeder\n";
}

// 2. Check Gallery
echo "\n2. Gallery Check:\n";
$gallery = App\Models\Gallery::where('status', 'published')->first();
if ($gallery) {
    echo "✅ Gallery ID: {$gallery->id}\n";
    echo "✅ Title: {$gallery->title}\n";
    echo "✅ Status: {$gallery->status}\n";
    $photoCount = $gallery->photos()->count();
    echo "✅ Photos: {$photoCount}\n";
} else {
    echo "❌ No published gallery found\n";
    echo "   Run: php artisan db:seed --class=CustomerGalleryTestSeeder\n";
}

// 3. Check Gallery Access
echo "\n3. Gallery Access Check:\n";
if ($customer && $gallery) {
    $access = App\Models\GalleryAccess::where('customer_id', $customer->id)
        ->where('gallery_id', $gallery->id)
        ->where('status', 'active')
        ->first();
    
    if ($access) {
        echo "✅ Access Status: {$access->status}\n";
        echo "✅ Gallery ID: {$access->gallery_id}\n";
        echo "✅ Customer ID: {$access->customer_id}\n";
    } else {
        echo "❌ No active gallery access found\n";
        echo "   Customer {$customer->id} cannot access Gallery {$gallery->id}\n";
    }
} else {
    echo "⚠️  Skipped (missing customer or gallery)\n";
}

// 4. Check Photos
echo "\n4. Photos Check:\n";
if ($gallery) {
    $photos = App\Models\Photo::where('gallery_id', $gallery->id)->get();
    echo "✅ Total Photos: " . $photos->count() . "\n";
    if ($photos->count() > 0) {
        echo "   First photo: {$photos->first()->original_name}\n";
    }
}

// Summary
echo "\n=== TEST DATA SUMMARY ===\n";
$customerOk = $customer !== null;
$galleryOk = $gallery !== null && $gallery->status === 'published';
$accessOk = isset($access) && $access !== null;
$photosOk = isset($photos) && $photos->count() > 0;

echo "Customer: " . ($customerOk ? "✅" : "❌") . "\n";
echo "Gallery: " . ($galleryOk ? "✅" : "❌") . "\n";
echo "Access: " . ($accessOk ? "✅" : "❌") . "\n";
echo "Photos: " . ($photosOk ? "✅" : "❌") . "\n";

if ($customerOk && $galleryOk && $accessOk && $photosOk) {
    echo "\n🎉 ALL TEST DATA READY!\n";
    echo "\nNext Steps:\n";
    echo "1. Test Backend API with Postman\n";
    echo "2. Test Frontend in Browser\n";
    echo "\nTest Credentials:\n";
    echo "Email: {$customer->user->email}\n";
    echo "Gallery ID: {$gallery->id}\n";
} else {
    echo "\n⚠️  MISSING TEST DATA\n";
    echo "\nRun this command to create test data:\n";
    echo "php artisan db:seed --class=CustomerGalleryTestSeeder\n";
}

echo "\n";
