<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/photographer/customers';

    private function photographer(): User
    {
        return User::factory()->create(['role' => 'photographer']);
    }

    private function customerOf(User $photographer, array $userAttributes = []): Customer
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => null] + $userAttributes);

        return Customer::create(['photographer_id' => $photographer->id, 'user_id' => $user->id]);
    }

    // --- Authentication and roles ---

    public function test_guests_cannot_access_customers(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, ['name' => 'A', 'email' => 'a@example.com'])->assertUnauthorized();
    }

    public function test_signed_out_browser_request_gets_401_json_not_a_login_redirect(): void
    {
        // Opening the API URL in a browser tab sends Accept: text/html.
        $this->get(self::URL, ['Accept' => 'text/html'])
            ->assertUnauthorized()
            ->assertJson(['success' => false, 'message' => 'Unauthenticated']);
    }

    public function test_customer_accounts_cannot_use_photographer_endpoints(): void
    {
        $customer = $this->customerOf($this->photographer());
        Sanctum::actingAs($customer->user);

        $this->getJson(self::URL)->assertForbidden();
    }

    // --- Create ---

    public function test_photographer_creates_customer_with_name_and_email_only(): void
    {
        $photographer = $this->photographer();
        Sanctum::actingAs($photographer);

        $response = $this->postJson(self::URL, ['name' => 'Anna Smith', 'email' => ' Anna@Example.com ']);

        $response->assertCreated()
            ->assertJsonPath('data.user.name', 'Anna Smith')
            ->assertJsonPath('data.user.email', 'anna@example.com')
            ->assertJsonPath('data.projects_count', 0);

        $user = User::where('email', 'anna@example.com')->first();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->password, 'Customers sign in with OTP and must not have a password.');
        $this->assertDatabaseHas('customers', ['photographer_id' => $photographer->id, 'user_id' => $user->id]);
    }

    public function test_create_validates_name_and_email(): void
    {
        Sanctum::actingAs($this->photographer());

        $this->postJson(self::URL, ['name' => '', 'email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_same_customer_cannot_be_added_twice_by_one_photographer(): void
    {
        $photographer = $this->photographer();
        $this->customerOf($photographer, ['email' => 'anna@example.com']);
        Sanctum::actingAs($photographer);

        $this->postJson(self::URL, ['name' => 'Anna', 'email' => 'anna@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_existing_customer_account_is_linked_for_a_second_photographer(): void
    {
        $first = $this->customerOf($this->photographer(), ['email' => 'anna@example.com']);
        $second = $this->photographer();
        Sanctum::actingAs($second);

        $this->postJson(self::URL, ['name' => 'Anna', 'email' => 'anna@example.com'])->assertCreated();

        $this->assertSame(1, User::where('email', 'anna@example.com')->count());
        $this->assertDatabaseHas('customers', ['photographer_id' => $second->id, 'user_id' => $first->user_id]);
    }

    public function test_photographer_email_cannot_be_added_as_customer(): void
    {
        $other = $this->photographer();
        Sanctum::actingAs($this->photographer());

        $this->postJson(self::URL, ['name' => 'X', 'email' => $other->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_deleted_customer_can_be_added_again(): void
    {
        $photographer = $this->photographer();
        $customer = $this->customerOf($photographer, ['email' => 'anna@example.com']);
        Sanctum::actingAs($photographer);

        $this->deleteJson(self::URL."/{$customer->id}")->assertOk();
        $this->postJson(self::URL, ['name' => 'Anna', 'email' => 'anna@example.com'])->assertCreated();
    }

    // --- List ---

    public function test_list_contains_only_own_customers_and_search_stays_scoped(): void
    {
        $photographer = $this->photographer();
        $this->customerOf($photographer, ['email' => 'mine@example.com']);
        $this->customerOf($this->photographer(), ['email' => 'other@example.com']);
        Sanctum::actingAs($photographer);

        $this->getJson(self::URL)->assertOk()->assertJsonCount(1, 'data.customers');
        $this->getJson(self::URL.'?search=example.com')->assertOk()
            ->assertJsonCount(1, 'data.customers')
            ->assertJsonPath('data.customers.0.user.email', 'mine@example.com');
    }

    public function test_per_page_is_capped(): void
    {
        Sanctum::actingAs($this->photographer());

        $this->getJson(self::URL.'?per_page=1000000')->assertOk()->assertJsonPath('data.pagination.per_page', 100);
    }

    // --- Ownership (IDOR) ---

    public function test_photographer_cannot_view_update_or_delete_another_photographers_customer(): void
    {
        $foreign = $this->customerOf($this->photographer(), ['name' => 'Original', 'email' => 'foreign@example.com']);
        Sanctum::actingAs($this->photographer());

        $this->getJson(self::URL."/{$foreign->id}")->assertForbidden();
        $this->putJson(self::URL."/{$foreign->id}", ['name' => 'Changed', 'email' => 'attacker@example.com'])->assertForbidden();
        $this->deleteJson(self::URL."/{$foreign->id}")->assertForbidden();

        $this->assertDatabaseHas('customers', ['id' => $foreign->id]);
        $this->assertDatabaseHas('users', ['id' => $foreign->user_id, 'name' => 'Original', 'email' => 'foreign@example.com']);
    }

    // --- Update ---

    public function test_photographer_updates_own_customer(): void
    {
        $photographer = $this->photographer();
        $customer = $this->customerOf($photographer);
        Sanctum::actingAs($photographer);

        $this->putJson(self::URL."/{$customer->id}", ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => '0771234567'])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'New Name')
            ->assertJsonPath('data.user.email', 'new@example.com')
            ->assertJsonPath('data.phone', '0771234567');
    }

    public function test_shared_customer_email_cannot_be_changed_by_one_photographer(): void
    {
        $first = $this->photographer();
        $customer = $this->customerOf($first, ['email' => 'anna@example.com']);
        $second = $this->photographer();
        $linked = Customer::create(['photographer_id' => $second->id, 'user_id' => $customer->user_id]);
        Sanctum::actingAs($second);

        $this->putJson(self::URL."/{$linked->id}", ['email' => 'attacker@example.com'])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $customer->user_id, 'email' => 'anna@example.com']);

        // Phone belongs to this photographer's own record, so it can still be changed.
        $this->putJson(self::URL."/{$linked->id}", ['phone' => '123'])->assertOk();
    }

    // --- Delete ---

    public function test_customer_with_projects_cannot_be_deleted(): void
    {
        $photographer = $this->photographer();
        $customer = $this->customerOf($photographer);
        Project::create([
            'photographer_id' => $photographer->id,
            'customer_id' => $customer->id,
            'name' => 'Wedding',
            'status' => 'draft',
        ]);
        Sanctum::actingAs($photographer);

        $this->deleteJson(self::URL."/{$customer->id}")->assertUnprocessable();
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_delete_keeps_the_customer_user_account(): void
    {
        $photographer = $this->photographer();
        $customer = $this->customerOf($photographer);
        Sanctum::actingAs($photographer);

        $this->deleteJson(self::URL."/{$customer->id}")->assertOk();

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('users', ['id' => $customer->user_id]);
    }
}
