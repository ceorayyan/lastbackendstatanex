<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationConfirmation;
use App\Models\LoginLog;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Models\UserPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * How long a registration verification code stays valid.
     */
    private const CODE_TTL_MINUTES = 15;

    /**
     * Start registration: validate details and email a one-time verification code.
     * No User row is created yet — that happens in verifyRegistration() once the
     * code is confirmed, so unverified signups never leave a stray account behind.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $code = PendingRegistration::generateCode();
        $plainPassword = trim($validated['password']);

        $pending = PendingRegistration::updateOrCreate(
            ['email' => $validated['email']],
            [
                'name' => $validated['name'],
                'password' => Hash::make($plainPassword),
                'plain_password' => $plainPassword,
                'code' => $code,
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            ]
        );

        $this->sendVerificationCode($pending);

        return response()->json([
            'email' => $pending->email,
            'expires_in_minutes' => self::CODE_TTL_MINUTES,
            'message' => 'We sent a verification code to your email address.',
        ], 201);
    }

    /**
     * Confirm the emailed code and create the real account.
     */
    public function verifyRegistration(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'code' => 'required|string',
        ]);

        $pending = PendingRegistration::where('email', $validated['email'])->first();

        if (!$pending) {
            return response()->json([
                'message' => 'No pending registration found for this email. Please sign up again.',
                'errors' => ['code' => ['No pending registration found for this email.']],
            ], 404);
        }

        if ($pending->isExpired()) {
            return response()->json([
                'message' => 'This code has expired. Please request a new one.',
                'errors' => ['code' => ['This code has expired.']],
            ], 422);
        }

        if (!hash_equals($pending->code, $validated['code'])) {
            return response()->json([
                'message' => 'That code is incorrect. Please try again.',
                'errors' => ['code' => ['That code is incorrect.']],
            ], 422);
        }

        $user = User::create([
            'name' => $pending->name,
            'email' => $pending->email,
            'password' => $pending->password, // already hashed
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        // Store plain password for admin reference
        UserPassword::create([
            'user_id' => $user->id,
            'plain_password' => $pending->plain_password,
        ]);

        $pending->delete();

        $this->linkPendingInvitations($user);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
            'token_type' => 'Bearer',
            'message' => 'Registration successful',
        ], 201);
    }

    /**
     * Re-send a fresh verification code for a still-pending registration.
     */
    public function resendVerificationCode(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
        ]);

        $pending = PendingRegistration::where('email', $validated['email'])->first();

        if (!$pending) {
            return response()->json([
                'message' => 'No pending registration found for this email. Please sign up again.',
            ], 404);
        }

        $pending->update([
            'code' => PendingRegistration::generateCode(),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        $this->sendVerificationCode($pending);

        return response()->json([
            'message' => 'We sent you a new verification code.',
            'expires_in_minutes' => self::CODE_TTL_MINUTES,
        ]);
    }

    /**
     * Email the current code for a pending registration; failure to send must
     * never block the request that triggered it (register or resend).
     */
    private function sendVerificationCode(PendingRegistration $pending): void
    {
        try {
            Mail::to($pending->email)->send(new RegistrationConfirmation(
                $pending->name,
                $pending->email,
                $pending->code,
                self::CODE_TTL_MINUTES
            ));
        } catch (\Exception $e) {
            \Log::error("Failed to send verification code to {$pending->email}: " . $e->getMessage());
        }
    }

    /**
     * Login user (for both admin and regular users).
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $validated['password'] = trim($validated['password']);

        $user = User::where('email', $validated['email'])->first();

        // Check if user exists
        if (!$user) {
            return response()->json([
                'message' => 'No account found with this email address.',
                'errors' => [
                    'email' => ['No account found with this email address.']
                ]
            ], 404);
        }

        // Check if password is correct
        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'The password you entered is incorrect.',
                'errors' => [
                    'password' => ['The password you entered is incorrect.']
                ]
            ], 401);
        }

        // Link pending invitations to this user (in case they were invited before signup)
        $this->linkPendingInvitations($user);

        // Update last login timestamp
        $user->update(['last_login_at' => now()]);

        // Record this login for usage-pattern analytics (peak hours/days on the admin dashboard)
        LoginLog::create(['user_id' => $user->id]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
            'token_type' => 'Bearer',
            'message' => 'Login successful',
        ]);
    }

    /**
     * Link pending invitations to user account.
     */
    private function linkPendingInvitations(User $user): void
    {
        \DB::table('review_members')
            ->where('email', $user->email)
            ->whereNull('user_id')
            ->update([
                'user_id' => $user->id,
                'status' => 'accepted',
                'accepted_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Get authenticated user.
     */
    public function user(Request $request)
    {
        return response()->json([
            'id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'role' => $request->user()->role,
        ]);
    }

    /**
     * Logout user.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Refresh token.
     */
    public function refresh(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        $token = $request->user()->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'message' => 'Token refreshed successfully',
        ]);
    }
}
