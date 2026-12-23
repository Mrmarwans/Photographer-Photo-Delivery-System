<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Creating Gallery Access...\n\n";

$customer = App\Models\Customer::find(4);
$gallery = App\Models\Gallery::where('status', 'published')->first();

if (!$customer) {
    echo "❌ Customer not found\n";
    exit(1);
}

if (!$gallery) {
    echo "❌ Gallery not found\n";
    exit(1);
}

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

echo "✅ Gallery Access Created!\n\n";
echo "Customer: {$customer->user->name} ({$customer->user->email})\n";
echo "Gallery: {$gallery->title}\n";
echo "Gallery ID: {$gallery->id}\n";
echo "Status: {$access->status}\n";
echo "\n🎉 Ready to test!\n";
