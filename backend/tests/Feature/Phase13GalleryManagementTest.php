<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Gallery;
use App\Models\GalleryAccess;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase13GalleryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $photographer;
    private Customer $customer;
    private Project $project;
    private Gallery $gallery;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test photographer
        $this->photographer = User::factory()->create([
            'email' => 'test@photographer.com',
            'role' => 'photographer',
        ]);

        // Create test customer
        $this->customer = Customer::factory()->create([
            'photographer_id' => $this->photographer->id,
            'name' => 'Test Customer',
            'email' => 'test@customer.com',
        ]);

        // Create test project
        $this->project = Project::factory()->create([
            'photographer_id' => $this->photographer->id,
            'customer_id' => $this->customer->id,
        ]);

        // Create test gallery
        $this->gallery = Gallery::factory()->create([
            'project_id' => $this->project->id,
            'title' => 'Test Gallery',
        ]);
    }

    /** @test */
    public function photographer_can_update_gallery_details()
    {
        Sanctum::actingAs($this->photographer);

        $response = $this->putJson("/api/photographer/galleries/{$this->gallery->id}", [
            'title' => 'Updated Gallery Title',
            'description' => 'Updated description',
            'status' => 'published',
            'allow_downloads' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Gallery updated successfully',
            ]);

        $this->assertDatabaseHas('galleries', [
            'id' => $this->gallery->id,
            'title' => 'Updated Gallery Title',
            'description' => 'Updated description',
            'status' => 'published',
            'allow_downloads' => true,
        ]);
    }

    /** @test */
    public function photographer_can_view_gallery_access_list()
    {
        Sanctum::actingAs($this->photographer);

        // Grant access to customer
        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        $response = $this->getJson("/api/photographer/galleries/{$this->gallery->id}/access");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'gallery_id' => $this->gallery->id,
                    'total_customers' => 1,
                    'active_customers' => 1,
                    'revoked_customers' => 0,
                ],
            ]);
    }

    /** @test */
    public function photographer_can_grant_access_to_customer()
    {
        Sanctum::actingAs($this->photographer);

        $response = $this->postJson("/api/photographer/galleries/{$this->gallery->id}/access", [
            'customer_id' => $this->customer->id,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Customer access granted successfully',
            ]);

        $this->assertDatabaseHas('gallery_access', [
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
        ]);
    }

    /** @test */
    public function photographer_cannot_grant_access_to_already_granted_customer()
    {
        Sanctum::actingAs($this->photographer);

        // Grant access first time
        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        // Try to grant again
        $response = $this->postJson("/api/photographer/galleries/{$this->gallery->id}/access", [
            'customer_id' => $this->customer->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Customer already has active access to this gallery',
            ]);
    }

    /** @test */
    public function photographer_can_revoke_customer_access()
    {
        Sanctum::actingAs($this->photographer);

        // Grant access first
        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        // Revoke access
        $response = $this->deleteJson("/api/photographer/galleries/{$this->gallery->id}/access/{$this->customer->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Customer access revoked successfully',
            ]);

        $this->assertDatabaseHas('gallery_access', [
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'revoked',
        ]);
    }

    /** @test */
    public function photographer_can_bulk_grant_access()
    {
        Sanctum::actingAs($this->photographer);

        // Create additional customers
        $customer2 = Customer::factory()->create(['photographer_id' => $this->photographer->id]);
        $customer3 = Customer::factory()->create(['photographer_id' => $this->photographer->id]);

        $response = $this->postJson("/api/photographer/galleries/{$this->gallery->id}/access/bulk-grant", [
            'customer_ids' => [$this->customer->id, $customer2->id, $customer3->id],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Bulk access grant completed',
                'data' => [
                    'summary' => [
                        'total_requested' => 3,
                        'newly_granted' => 3,
                    ],
                ],
            ]);

        $this->assertDatabaseCount('gallery_access', 3);
    }

    /** @test */
    public function photographer_can_bulk_revoke_access()
    {
        Sanctum::actingAs($this->photographer);

        // Create and grant access to multiple customers
        $customer2 = Customer::factory()->create(['photographer_id' => $this->photographer->id]);
        
        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $customer2->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        // Bulk revoke
        $response = $this->postJson("/api/photographer/galleries/{$this->gallery->id}/access/bulk-revoke", [
            'customer_ids' => [$this->customer->id, $customer2->id],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Bulk access revoke completed',
                'data' => [
                    'summary' => [
                        'revoked_count' => 2,
                    ],
                ],
            ]);

        $this->assertEquals(2, GalleryAccess::where('status', 'revoked')->count());
    }

    /** @test */
    public function photographer_can_view_available_customers()
    {
        Sanctum::actingAs($this->photographer);

        // Create additional customer
        $customer2 = Customer::factory()->create(['photographer_id' => $this->photographer->id]);

        // Grant access to first customer only
        GalleryAccess::create([
            'gallery_id' => $this->gallery->id,
            'customer_id' => $this->customer->id,
            'status' => 'active',
            'granted_at' => now(),
        ]);

        $response = $this->getJson("/api/photographer/galleries/{$this->gallery->id}/access/available");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_available' => 1,
                ],
            ]);

        // Available customers should not include customer with active access
        $customers = $response->json('data.customers');
        $this->assertCount(1, $customers);
        $this->assertEquals($customer2->id, $customers[0]['id']);
    }

    /** @test */
    public function photographer_cannot_access_other_photographers_gallery()
    {
        $otherPhotographer = User::factory()->create(['role' => 'photographer']);
        Sanctum::actingAs($otherPhotographer);

        $response = $this->getJson("/api/photographer/galleries/{$this->gallery->id}/access");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized: This gallery does not belong to you',
            ]);
    }

    /** @test */
    public function photographer_cannot_grant_access_to_other_photographers_customer()
    {
        $otherPhotographer = User::factory()->create(['role' => 'photographer']);
        $otherCustomer = Customer::factory()->create(['photographer_id' => $otherPhotographer->id]);

        Sanctum::actingAs($this->photographer);

        $response = $this->postJson("/api/photographer/galleries/{$this->gallery->id}/access", [
            'customer_id' => $otherCustomer->id,
        ]);

        $response->assertStatus(422); // Validation should fail
    }

    /** @test */
    public function unauthenticated_user_cannot_access_gallery_management()
    {
        $response = $this->getJson("/api/photographer/galleries/{$this->gallery->id}/access");

        $response->assertStatus(401);
    }
}
