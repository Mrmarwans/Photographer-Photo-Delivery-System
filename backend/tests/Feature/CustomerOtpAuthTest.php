<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerOtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake(); // Prevent actual emails from being sent
    }

    /** @test */
    public function customer_can_request_otp()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        $response = $this->postJson('/api/customer/auth/request-otp', [
            'email' => 'customer@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Verify OTP was stored in database
        $this->assertDatabaseHas('otp_verifications', [
            'email' => 'customer@example.com',
        ]);
    }

    /** @test */
    public function request_otp_does_not_reveal_non_existent_email()
    {
        $response = $this->postJson('/api/customer/auth/request-otp', [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Verify no OTP was actually created
        $this->assertDatabaseMissing('otp_verifications', [
            'email' => 'nonexistent@example.com',
        ]);
    }

    /** @test */
    public function customer_can_verify_valid_otp()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        $customer = Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        // Manually insert a valid OTP
        $otp = '123456';
        DB::table('otp_verifications')->insert([
            'email' => 'customer@example.com',
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/customer/auth/verify-otp', [
            'email' => 'customer@example.com',
            'otp' => $otp,
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'token',
                'customer',
            ],
        ]);

        // Verify OTP was marked as verified
        $otpRecord = DB::table('otp_verifications')
            ->where('email', 'customer@example.com')
            ->latest()
            ->first();

        $this->assertNotNull($otpRecord->verified_at);
    }

    /** @test */
    public function customer_cannot_verify_expired_otp()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        // Manually insert an expired OTP
        $otp = '123456';
        DB::table('otp_verifications')->insert([
            'email' => 'customer@example.com',
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->subMinutes(1), // Expired
            'attempts' => 0,
            'last_sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/customer/auth/verify-otp', [
            'email' => 'customer@example.com',
            'otp' => $otp,
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
        ]);
    }

    /** @test */
    public function customer_cannot_verify_invalid_otp()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        // Manually insert a valid OTP
        $correctOtp = '123456';
        DB::table('otp_verifications')->insert([
            'email' => 'customer@example.com',
            'otp_hash' => Hash::make($correctOtp),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/customer/auth/verify-otp', [
            'email' => 'customer@example.com',
            'otp' => '999999', // Wrong OTP
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
        ]);

        // Verify attempts was incremented
        $otpRecord = DB::table('otp_verifications')
            ->where('email', 'customer@example.com')
            ->latest()
            ->first();

        $this->assertEquals(1, $otpRecord->attempts);
    }

    /** @test */
    public function customer_cannot_use_otp_after_max_attempts()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        // Manually insert an OTP with max attempts
        $otp = '123456';
        DB::table('otp_verifications')->insert([
            'email' => 'customer@example.com',
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 5, // Max attempts reached
            'last_sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/customer/auth/verify-otp', [
            'email' => 'customer@example.com',
            'otp' => $otp,
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
        ]);
    }

    /** @test */
    public function authenticated_customer_can_logout()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
        ]);

        // Create token
        $token = $customerUser->createToken('customer-access', ['customer'])->plainTextToken;

        $response = $this->postJson('/api/customer/auth/logout', [], [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Verify token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $customerUser->id,
            'tokenable_type' => User::class,
        ]);
    }

    /** @test */
    public function authenticated_customer_can_get_their_info()
    {
        // Create a photographer
        $photographer = User::factory()->create([
            'role' => 'photographer',
        ]);

        // Create a customer user
        $customerUser = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'John Doe',
            'role' => 'customer',
        ]);

        // Create customer
        $customer = Customer::create([
            'photographer_id' => $photographer->id,
            'user_id' => $customerUser->id,
            'phone' => '555-1234',
        ]);

        // Create token
        $token = $customerUser->createToken('customer-access', ['customer'])->plainTextToken;

        $response = $this->getJson('/api/customer/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => $customer->id,
                    'name' => 'John Doe',
                    'email' => 'customer@example.com',
                    'phone' => '555-1234',
                ],
            ],
        ]);
    }
}
