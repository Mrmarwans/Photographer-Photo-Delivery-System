<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Gallery;
use App\Models\GalleryAccess;
use App\Models\Photo;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerGalleryTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating test data for Customer Gallery Access...');

        // 1. Create Photographer
        $photographer = User::firstOrCreate(
            ['email' => 'photographer@test.com'],
            [
                'name' => 'Test Photographer',
                'password' => Hash::make('password'),
                'role' => 'photographer',
            ]
        );
        $this->command->info("✓ Photographer: {$photographer->email}");

        // 2. Create Customer User
        $customerUser = User::firstOrCreate(
            ['email' => 'marwanrj310@gmail.com'],
            [
                'name' => 'John Smith',
                'password' => Hash::make('password'),
                'role' => 'customer',
            ]
        );
        $this->command->info("✓ Customer User: {$customerUser->email}");

        // 3. Create Customer Record
        $customer = Customer::firstOrCreate(
            ['user_id' => $customerUser->id],
            [
                'photographer_id' => $photographer->id,
                'phone' => '555-1234',
            ]
        );
        $this->command->info("✓ Customer Record ID: {$customer->id}");

        // 4. Create Project
        $project = Project::firstOrCreate(
            [
                'photographer_id' => $photographer->id,
                'customer_id' => $customer->id,
                'name' => 'Smith Wedding Photography'
            ],
            [
                'description' => 'Beautiful wedding photography session',
                'status' => 'active',
                'shoot_date' => now()->subDays(7),
            ]
        );
        $this->command->info("✓ Project: {$project->name}");

        // 5. Create Gallery (Published)
        $gallery = Gallery::firstOrCreate(
            ['project_id' => $project->id],
            [
                'title' => 'Smith Wedding',
                'description' => 'Your beautiful wedding day captured in 59 stunning photos.',
                'status' => 'published',
                'allow_downloads' => true,
                'published_at' => now()->subDays(2),
                'expires_at' => now()->addDays(30),
            ]
        );
        $this->command->info("✓ Gallery: {$gallery->title} (ID: {$gallery->id})");

        // 6. Grant Gallery Access to Customer
        $galleryAccess = GalleryAccess::firstOrCreate(
            [
                'gallery_id' => $gallery->id,
                'customer_id' => $customer->id,
            ],
            [
                'status' => 'active',
                'granted_at' => now()->subDays(2),
            ]
        );
        $this->command->info("✓ Gallery Access: Status = {$galleryAccess->status}");

        // 7. Create Sample Photos
        $photoData = [
            ['original_name' => 'DSC_0001.jpg', 'size_bytes' => 2456789],
            ['original_name' => 'DSC_0002.jpg', 'size_bytes' => 2567890],
            ['original_name' => 'DSC_0003.jpg', 'size_bytes' => 2678901],
            ['original_name' => 'DSC_0004.jpg', 'size_bytes' => 2789012],
            ['original_name' => 'DSC_0005.jpg', 'size_bytes' => 2890123],
        ];

        $photoCount = 0;
        foreach ($photoData as $index => $data) {
            Photo::firstOrCreate(
                [
                    'gallery_id' => $gallery->id,
                    'original_name' => $data['original_name'],
                ],
                [
                    'provider' => 'google_drive',
                    'provider_file_id' => 'fake_drive_id_' . ($index + 1),
                    'preview_path' => 'photos/previews/preview_' . $data['original_name'],
                    'thumbnail_path' => 'photos/thumbnails/thumb_' . $data['original_name'],
                    'size_bytes' => $data['size_bytes'],
                    'mime_type' => 'image/jpeg',
                    'width' => 1920,
                    'height' => 1080,
                    'processing_status' => 'completed',
                ]
            );
            $photoCount++;
        }
        $this->command->info("✓ Created {$photoCount} sample photos");

        // 8. Create Second Gallery (Unpublished - should NOT be visible)
        $draftProject = Project::firstOrCreate(
            [
                'photographer_id' => $photographer->id,
                'customer_id' => $customer->id,
                'name' => 'Summer Portraits'
            ],
            [
                'description' => 'Summer portrait session',
                'status' => 'active',
                'shoot_date' => now()->subDays(3),
            ]
        );

        $draftGallery = Gallery::firstOrCreate(
            ['project_id' => $draftProject->id],
            [
                'title' => 'Summer Portraits (Draft)',
                'description' => 'Draft gallery - should not be visible to customer',
                'status' => 'draft',
                'allow_downloads' => false,
                'published_at' => null,
                'expires_at' => null,
            ]
        );
        $this->command->info("✓ Draft Gallery: {$draftGallery->title} (Should be hidden)");

        // Summary
        $this->command->info('');
        $this->command->info('==========================================');
        $this->command->info('Test Data Created Successfully!');
        $this->command->info('==========================================');
        $this->command->info('');
        $this->command->info('📧 Customer Email: customer@test.com');
        $this->command->info('🔑 Password: password (not needed - uses OTP)');
        $this->command->info('🎨 Published Gallery ID: ' . $gallery->id);
        $this->command->info('📸 Photos: ' . $photoCount);
        $this->command->info('🚫 Draft Gallery ID: ' . $draftGallery->id . ' (hidden)');
        $this->command->info('');
        $this->command->info('Next Steps:');
        $this->command->info('1. Request OTP for: customer@test.com');
        $this->command->info('2. Verify OTP and get token');
        $this->command->info('3. Use token to access galleries');
        $this->command->info('');
    }
}
