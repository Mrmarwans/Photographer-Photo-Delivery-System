<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class OtpService
{
    /**
     * OTP Configuration
     */
    private const OTP_LENGTH = 6;
    private const OTP_EXPIRY_MINUTES = 5;
    private const MAX_ATTEMPTS = 5;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const RATE_LIMIT_MAX_REQUESTS = 3;
    private const RATE_LIMIT_WINDOW_MINUTES = 15;

    /**
     * Generate a new OTP for a customer email
     *
     * @param string $email Customer email address
     * @return array ['otp' => string, 'expires_at' => Carbon]
     * @throws \Exception
     */
    public function generateOtp(string $email): array
    {
        // Check rate limiting
        if (!$this->checkRateLimit($email)) {
            throw new \Exception('Too many OTP requests. Please try again in 15 minutes.');
        }

        // Check resend cooldown
        if (!$this->checkResendCooldown($email)) {
            throw new \Exception('Please wait 60 seconds before requesting a new code.');
        }

        // Generate 6-digit OTP
        $otp = $this->generateRandomOtp();

        // Hash the OTP for secure storage
        $otpHash = Hash::make($otp);

        // Calculate expiry time
        $expiresAt = Carbon::now()->addMinutes(self::OTP_EXPIRY_MINUTES);

        // Invalidate any existing OTP for this email
        DB::table('otp_verifications')
            ->where('email', $email)
            ->where('verified_at', null)
            ->update(['verified_at' => Carbon::now()]); // Mark as used

        // Store new OTP
        DB::table('otp_verifications')->insert([
            'email' => $email,
            'otp_hash' => $otpHash,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'last_sent_at' => Carbon::now(),
            'verified_at' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // Increment rate limit counter
        $this->incrementRateLimit($email);

        return [
            'otp' => $otp,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Verify an OTP
     *
     * @param string $email Customer email
     * @param string $otp OTP to verify
     * @return bool True if valid, false otherwise
     * @throws \Exception
     */
    public function verifyOtp(string $email, string $otp): bool
    {
        // Find the latest unused OTP for this email
        $otpRecord = DB::table('otp_verifications')
            ->where('email', $email)
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$otpRecord) {
            throw new \Exception('No OTP found. Please request a new code.');
        }

        // Check if expired
        if (Carbon::parse($otpRecord->expires_at)->isPast()) {
            throw new \Exception('OTP has expired. Please request a new code.');
        }

        // Check attempt limit
        if ($otpRecord->attempts >= self::MAX_ATTEMPTS) {
            throw new \Exception('Maximum verification attempts exceeded. Please request a new code.');
        }

        // Verify the OTP
        $isValid = Hash::check($otp, $otpRecord->otp_hash);

        if ($isValid) {
            // Mark as verified
            DB::table('otp_verifications')
                ->where('id', $otpRecord->id)
                ->update([
                    'verified_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);

            return true;
        } else {
            // Increment attempt count
            DB::table('otp_verifications')
                ->where('id', $otpRecord->id)
                ->increment('attempts');

            $attemptsLeft = self::MAX_ATTEMPTS - ($otpRecord->attempts + 1);

            if ($attemptsLeft > 0) {
                throw new \Exception("Invalid OTP. {$attemptsLeft} attempts remaining.");
            } else {
                throw new \Exception('Maximum verification attempts exceeded. Please request a new code.');
            }
        }
    }

    /**
     * Check if customer can request a new OTP (rate limiting)
     *
     * @param string $email Customer email
     * @return bool True if allowed, false if rate limited
     */
    private function checkRateLimit(string $email): bool
    {
        $cacheKey = "otp_rate_limit:{$email}";
        $count = Cache::get($cacheKey, 0);

        return $count < self::RATE_LIMIT_MAX_REQUESTS;
    }

    /**
     * Increment rate limit counter
     *
     * @param string $email Customer email
     * @return void
     */
    private function incrementRateLimit(string $email): void
    {
        $cacheKey = "otp_rate_limit:{$email}";
        $count = Cache::get($cacheKey, 0);
        
        Cache::put(
            $cacheKey,
            $count + 1,
            Carbon::now()->addMinutes(self::RATE_LIMIT_WINDOW_MINUTES)
        );
    }

    /**
     * Check if customer must wait before requesting another OTP
     *
     * @param string $email Customer email
     * @return bool True if allowed, false if must wait
     */
    private function checkResendCooldown(string $email): bool
    {
        $lastSent = DB::table('otp_verifications')
            ->where('email', $email)
            ->orderBy('last_sent_at', 'desc')
            ->value('last_sent_at');

        if (!$lastSent) {
            return true;
        }

        $cooldownEnd = Carbon::parse($lastSent)->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        return Carbon::now()->isAfter($cooldownEnd);
    }

    /**
     * Get remaining cooldown time in seconds
     *
     * @param string $email Customer email
     * @return int Seconds remaining, 0 if no cooldown
     */
    public function getRemainingCooldown(string $email): int
    {
        $lastSent = DB::table('otp_verifications')
            ->where('email', $email)
            ->orderBy('last_sent_at', 'desc')
            ->value('last_sent_at');

        if (!$lastSent) {
            return 0;
        }

        $cooldownEnd = Carbon::parse($lastSent)->addSeconds(self::RESEND_COOLDOWN_SECONDS);
        $now = Carbon::now();

        if ($now->isAfter($cooldownEnd)) {
            return 0;
        }

        return $now->diffInSeconds($cooldownEnd);
    }

    /**
     * Generate a random numeric OTP
     *
     * @return string
     */
    private function generateRandomOtp(): string
    {
        $min = pow(10, self::OTP_LENGTH - 1);
        $max = pow(10, self::OTP_LENGTH) - 1;

        return (string) random_int($min, $max);
    }

    /**
     * Clean up expired OTPs (for maintenance/cleanup jobs)
     *
     * @return int Number of deleted records
     */
    public function cleanupExpiredOtps(): int
    {
        return DB::table('otp_verifications')
            ->where('expires_at', '<', Carbon::now()->subHours(24))
            ->delete();
    }
}
