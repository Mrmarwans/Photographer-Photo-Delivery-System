<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\CustomerOtpMail;
use App\Models\Customer;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * OTP Service instance
     */
    protected OtpService $otpService;

    /**
     * Constructor
     */
    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Request OTP for customer authentication
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email address.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        try {
            // Find customer by email
            $customer = Customer::with('user')
                ->whereHas('user', function ($query) use ($email) {
                    $query->where('email', $email);
                })
                ->first();

            // Security: Don't reveal if email exists or not (prevent email enumeration)
            // Always return success message even if customer doesn't exist
            if (!$customer) {
                return response()->json([
                    'success' => true,
                    'message' => 'If this email is registered, a verification code has been sent.',
                ]);
            }

            // Generate OTP
            $otpData = $this->otpService->generateOtp($email);

            // Send email
            Mail::to($email)->send(new CustomerOtpMail(
                customerName: $customer->user->name,
                otp: $otpData['otp'],
                expiryMinutes: 5
            ));

            return response()->json([
                'success' => true,
                'message' => 'If this email is registered, a verification code has been sent.',
            ]);

        } catch (\Exception $e) {
            // Log error but don't expose details to user
            \Log::error('OTP request failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 429);
        }
    }

    /**
     * Verify OTP and authenticate customer
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
            'otp' => 'required|string|size:6|regex:/^[0-9]{6}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid input.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));
        $otp = trim($request->otp);

        try {
            // Find customer
            $customer = Customer::with('user')
                ->whereHas('user', function ($query) use ($email) {
                    $query->where('email', $email);
                })
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials.',
                ], 401);
            }

            // Verify OTP
            $isValid = $this->otpService->verifyOtp($email, $otp);

            if (!$isValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired OTP.',
                ], 401);
            }

            // Create authentication token
            $token = $customer->user->createToken(
                'customer-access',
                ['customer'],
                now()->addDays(30)
            )->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Authentication successful.',
                'data' => [
                    'token' => $token,
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->user->name,
                        'email' => $customer->user->email,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }
    }

    /**
     * Resend OTP
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email address.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        try {
            // Check cooldown
            $remainingCooldown = $this->otpService->getRemainingCooldown($email);
            if ($remainingCooldown > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Please wait {$remainingCooldown} seconds before requesting a new code.",
                    'data' => [
                        'cooldown_seconds' => $remainingCooldown,
                    ],
                ], 429);
            }

            // Find customer
            $customer = Customer::with('user')
                ->whereHas('user', function ($query) use ($email) {
                    $query->where('email', $email);
                })
                ->first();

            // Security: Don't reveal if email exists
            if (!$customer) {
                return response()->json([
                    'success' => true,
                    'message' => 'If this email is registered, a new verification code has been sent.',
                ]);
            }

            // Generate new OTP
            $otpData = $this->otpService->generateOtp($email);

            // Send email
            Mail::to($email)->send(new CustomerOtpMail(
                customerName: $customer->user->name,
                otp: $otpData['otp'],
                expiryMinutes: 5
            ));

            return response()->json([
                'success' => true,
                'message' => 'If this email is registered, a new verification code has been sent.',
            ]);

        } catch (\Exception $e) {
            \Log::error('OTP resend failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 429);
        }
    }

    /**
     * Logout customer
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Get authenticated customer info
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => $customer->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $customer->phone,
                ],
            ],
        ]);
    }
}
