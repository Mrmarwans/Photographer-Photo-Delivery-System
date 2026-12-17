<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_approved_business_and_infrastructure_tables_exist(): void
    {
        $expectedTables = [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'personal_access_tokens',
            'customers',
            'projects',
            'galleries',
            'photos',
            'gallery_access',
            'google_drive_connections',
            'gallery_drive_folders',
            'otp_verifications',
            'gallery_invitations',
            'gallery_activity_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [$table] to exist.");
        }
    }

    public function test_all_business_tables_have_expected_columns(): void
    {
        $expectedColumns = [
            'users' => [
                'id', 'name', 'email', 'email_verified_at', 'password', 'role', 'remember_token', 'created_at', 'updated_at',
            ],
            'customers' => [
                'id', 'photographer_id', 'user_id', 'phone', 'created_at', 'updated_at',
            ],
            'projects' => [
                'id', 'photographer_id', 'customer_id', 'name', 'description', 'shoot_date', 'status', 'created_at', 'updated_at',
            ],
            'galleries' => [
                'id', 'project_id', 'title', 'description', 'status', 'allow_downloads', 'published_at', 'expires_at', 'created_at', 'updated_at',
            ],
            'photos' => [
                'id', 'gallery_id', 'provider', 'original_name', 'provider_file_id', 'mime_type', 'size_bytes', 'width', 'height', 'preview_path', 'thumbnail_path', 'processing_status', 'created_at', 'updated_at',
            ],
            'gallery_access' => [
                'id', 'gallery_id', 'customer_id', 'status', 'granted_at', 'revoked_at', 'created_at', 'updated_at',
            ],
            'google_drive_connections' => [
                'id', 'user_id', 'google_account_email', 'access_token', 'refresh_token', 'token_expires_at', 'root_folder_id', 'status', 'connected_at', 'created_at', 'updated_at',
            ],
            'gallery_drive_folders' => [
                'id', 'gallery_id', 'drive_folder_id', 'folder_name', 'created_at', 'updated_at',
            ],
            'otp_verifications' => [
                'id', 'email', 'otp_hash', 'expires_at', 'attempts', 'last_sent_at', 'verified_at', 'created_at', 'updated_at',
            ],
            'gallery_invitations' => [
                'id', 'gallery_id', 'customer_id', 'email', 'token_hash', 'status', 'expires_at', 'sent_at', 'accepted_at', 'created_at', 'updated_at',
            ],
            'gallery_activity_logs' => [
                'id', 'gallery_id', 'actor_user_id', 'action', 'metadata', 'created_at',
            ],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                "Expected table [$table] to contain all approved columns."
            );
        }
    }

    public function test_unique_nullable_and_restrict_constraints_are_enforced(): void
    {
        $now = now()->toDateTimeString();

        $photographerId = DB::table('users')->insertGetId([
            'name' => 'Studio Photographer',
            'email' => 'studio@example.com',
            'password' => bcrypt('secret123'),
            'role' => 'photographer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Customer user accounts do not require a password (OTP-only auth).
        $customerUserId = DB::table('users')->insertGetId([
            'name' => 'A. Smith',
            'email' => 'a.smith@mail.com',
            'password' => null,
            'role' => 'customer',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Unique user email check.
        $this->assertThrows(function () use ($now): void {
            DB::table('users')->insert([
                'name' => 'Duplicate Email',
                'email' => 'a.smith@mail.com',
                'password' => null,
                'role' => 'customer',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        $customerId = DB::table('customers')->insertGetId([
            'photographer_id' => $photographerId,
            'user_id' => $customerUserId,
            'phone' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Unique (photographer_id, user_id) check.
        $this->assertThrows(function () use ($photographerId, $customerUserId, $now): void {
            DB::table('customers')->insert([
                'photographer_id' => $photographerId,
                'user_id' => $customerUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        $projectId = DB::table('projects')->insertGetId([
            'photographer_id' => $photographerId,
            'customer_id' => $customerId,
            'name' => 'Smith Wedding',
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $galleryId = DB::table('galleries')->insertGetId([
            'project_id' => $projectId,
            'title' => 'Smith Wedding',
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertFalse((bool) DB::table('galleries')->where('id', $galleryId)->value('allow_downloads'));

        // At most one gallery per project.
        $this->assertThrows(function () use ($projectId, $now): void {
            DB::table('galleries')->insert([
                'project_id' => $projectId,
                'title' => 'Duplicate Gallery',
                'status' => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        // Photos allow NULL provider_file_id while queued/pending.
        $photoId = DB::table('photos')->insertGetId([
            'gallery_id' => $galleryId,
            'provider' => 'google_drive',
            'original_name' => 'IMG_0412.jpg',
            'provider_file_id' => null,
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024000,
            'processing_status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertNull(DB::table('photos')->where('id', $photoId)->value('provider_file_id'));

        // Unique (gallery_id, customer_id) on gallery_access.
        DB::table('gallery_access')->insert([
            'gallery_id' => $galleryId,
            'customer_id' => $customerId,
            'status' => 'active',
            'granted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertThrows(function () use ($galleryId, $customerId, $now): void {
            DB::table('gallery_access')->insert([
                'gallery_id' => $galleryId,
                'customer_id' => $customerId,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        // One Google Drive connection per photographer user.
        DB::table('google_drive_connections')->insert([
            'user_id' => $photographerId,
            'status' => 'connected',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertThrows(function () use ($photographerId, $now): void {
            DB::table('google_drive_connections')->insert([
                'user_id' => $photographerId,
                'status' => 'connected',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        // One Drive folder mapping per gallery.
        DB::table('gallery_drive_folders')->insert([
            'gallery_id' => $galleryId,
            'drive_folder_id' => 'folder_123',
            'folder_name' => 'Smith Wedding',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertThrows(function () use ($galleryId, $now): void {
            DB::table('gallery_drive_folders')->insert([
                'gallery_id' => $galleryId,
                'drive_folder_id' => 'folder_456',
                'folder_name' => 'Duplicate Folder',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, QueryException::class);

        // RESTRICT foreign key behavior protects parent records from cascade deletion.
        $this->assertThrows(function () use ($galleryId): void {
            DB::table('galleries')->where('id', $galleryId)->delete();
        }, QueryException::class);

        $this->assertThrows(function () use ($projectId): void {
            DB::table('projects')->where('id', $projectId)->delete();
        }, QueryException::class);
    }
}
