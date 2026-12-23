<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Testing API Endpoint\n";
echo "====================\n\n";

// Get a customer token
$customer = App\Models\Customer::find(3);
if (!$customer) {
    echo "✗ Customer not found\n";
    exit(1);
}

$user = $customer->user;
if (!$user) {
    echo "✗ User not found\n";
    exit(1);
}

// Create a token
$token = $user->createToken('test-token')->plainTextToken;
echo "✓ Token created\n";
echo "  Token: {$token}\n\n";

// Get gallery and photo IDs
$gallery = App\Models\Gallery::find(2);
$photo = App\Models\Photo::where('gallery_id', 2)->first();

if (!$gallery || !$photo) {
    echo "✗ Gallery or photo not found\n";
    exit(1);
}

echo "✓ Testing with:\n";
echo "  Gallery ID: {$gallery->id}\n";
echo "  Photo ID: {$photo->id}\n\n";

// Test the download endpoint
$url = "http://localhost:8000/api/customer/galleries/{$gallery->id}/photos/{$photo->id}/download";
echo "Testing URL: {$url}\n\n";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$token}",
    "Accept: application/json"
]);
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Response Code: {$httpCode}\n";
echo "Response:\n";
echo substr($response, 0, 500) . "\n";

if ($httpCode === 200) {
    echo "\n✓ SUCCESS! Download endpoint is working!\n";
} else {
    echo "\n✗ FAILED with status {$httpCode}\n";
}
