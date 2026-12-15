<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailTemplateRenderer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerApiAuthController extends Controller
{
    public function __construct(private EmailTemplateRenderer $emailTemplates) {}

    public function signup(Request $request): JsonResponse
    {
        $firstName = $request->input('firstName') ?? $request->input('first_name') ?? $request->input('firstname');
        $lastName = $request->input('lastName') ?? $request->input('last_name') ?? $request->input('lastname');

        $name = trim(implode(' ', array_filter([
            $firstName,
            $lastName,
        ], fn (mixed $part): bool => is_string($part) && trim($part) !== '')));

        if (is_string($request->input('name')) && trim($request->input('name')) !== '') {
            $name = trim($request->input('name'));
        }

        $request->merge(['name' => $name, 'email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $existingUser = User::query()->where('email', $data['email'])->first();

        if ($existingUser) {
            if ($existingUser->role === 'customer' && ! $existingUser->email_verified_at) {
                $otp = $this->sendVerificationNotification($existingUser);

                return response()->json([
                    'success' => true,
                    'message' => 'A 4-digit verification code has been sent to your email address.',
                    'userId' => $existingUser->id,
                    'data' => [
                        'user_id' => $existingUser->id,
                        'otp' => $otp,
                    ],
                ]);
            }

            throw ValidationException::withMessages([
                'email' => ['An account already exists for this email address.'],
            ]);
        }

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'customer',
            'is_active' => true,
        ]);

        $otp = $this->sendVerificationNotification($user);

        if ($this->emailTemplates->isSmtpActive()) {
            $this->emailTemplates->sendTo($user->email, 'welcome', 'Welcome to Accessories', 'Hello {{ customer_name }}, welcome to Accessories.', ['customer_name' => $user->name]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your account was created. Please enter the 4-digit verification code sent to your email.',
            'userId' => $user->id,
            'data' => [
                'user_id' => $user->id,
                'otp' => $otp,
            ],
        ], 201);
    }

    public function verifyEmail(Request $request, int $user, string $hash): JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->failure('This verification link is invalid or has expired.', 400);
        }

        $customer = User::query()->whereKey($user)->where('role', 'customer')->first();

        if (! $customer || ! hash_equals(sha1($customer->email), $hash)) {
            return $this->failure('This verification link is invalid or has expired.', 400);
        }

        if (! $customer->email_verified_at) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Your email address has been verified. You can now sign in.',
            'data' => ['verified' => true],
        ]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $customer = User::query()
            ->where('email', Str::lower(trim($data['email'])))
            ->where('role', 'customer')
            ->whereNull('email_verified_at')
            ->first();

        $otp = null;
        if ($customer) {
            $otp = $this->sendVerificationNotification($customer);
        }

        return response()->json([
            'success' => true,
            'message' => 'If the account needs verification, a 4-digit code has been sent to its email address.',
            'data' => $otp ? ['otp' => $otp] : null,
        ]);
    }

    public function signin(Request $request): JsonResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $customer = User::query()->where('email', $credentials['email'])->first();

        if (! $customer || $customer->role !== 'customer' || ! $customer->is_active || ! Hash::check($credentials['password'], $customer->password)) {
            return $this->failure('The provided customer credentials are incorrect.', 401);
        }

        if (! $customer->email_verified_at) {
            $smtpActive = $this->emailTemplates->isSmtpActive();
            $verificationSent = false;

            if ($smtpActive) {
                $throttleKey = 'signin_resend_verification:'.$customer->id;
                if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
                    $seconds = RateLimiter::availableIn($throttleKey);
                    $message = "Your email address is not verified. A verification link was recently sent. Please check your inbox or wait {$seconds} seconds before requesting another.";
                } else {
                    RateLimiter::hit($throttleKey, 60);
                    $this->sendVerificationLink($customer);
                    $message = 'Your email address is not verified. A new verification link has been sent to your email address.';
                    $verificationSent = true;
                }
            } else {
                $message = 'Your email address is not verified. Verification email dispatch is currently unavailable; please contact support.';
            }

            return $this->failure($message, 403, [
                'code' => 'email_not_verified',
                'verification_sent' => $verificationSent,
            ]);
        }

        $customer->update(['last_login_at' => now()]);

        $plainTextToken = Str::random(64);
        $expiresAt = now()->addDays(30);

        DB::table('api_access_tokens')->insert([
            'user_id' => $customer->id,
            'name' => $credentials['device_name'] ?? 'storefront',
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Signed in successfully.',
            'token' => $plainTextToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $this->customerData($customer),
        ]);
    }

    public function signout(Request $request): JsonResponse
    {
        DB::table('api_access_tokens')
            ->where('id', $request->attributes->get('customer_api_token_id'))
            ->delete();

        return response()->json(['success' => true, 'message' => 'Signed out successfully.', 'data' => null]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['user' => $this->customerData($request->user())],
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $this->sendPasswordResetOtp(Str::lower(trim($data['email'])));

        return $this->passwordOtpResponse();
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $this->sendPasswordResetOtp(Str::lower(trim($data['email'])));

        return $this->passwordOtpResponse();
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:4'],
        ]);
        $email = Str::lower(trim($data['email']));
        $reset = DB::table('customer_password_reset_tokens')->where('email', $email)->first();

        if (! $reset || ! str_starts_with($reset->token, 'otp:') || $this->tokenIsExpired($reset, 10) || ! Hash::check($data['otp'], substr($reset->token, 4))) {
            return $this->failure('The verification code is invalid or has expired.', 400);
        }

        $customer = User::query()->where('email', $email)->where('role', 'customer')->first();
        if ($customer && ! $customer->email_verified_at) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }

        $plainTextResetToken = Crypt::encryptString($email.'|'.Str::random(64));
        DB::table('customer_password_reset_tokens')->where('email', $email)->update([
            'token' => 'reset:'.Hash::make($plainTextResetToken),
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'The verification code is valid.',
            'verified' => true,
            'refreshToken' => $plainTextResetToken,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
            'refreshToken' => ['required_without_all:resetToken,reset_token', 'string', 'max:2048'],
            'resetToken' => ['required_without_all:refreshToken,reset_token', 'string', 'max:2048'],
            'reset_token' => ['required_without_all:refreshToken,resetToken', 'string', 'max:2048'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);
        $plainTextResetToken = $data['refreshToken'] ?? $data['resetToken'] ?? $data['reset_token'];

        try {
            [$tokenEmail] = explode('|', Crypt::decryptString($plainTextResetToken), 2);
        } catch (\Throwable) {
            return $this->failure('The password reset session is invalid or has expired.', 400);
        }

        $email = Str::lower(trim($data['email'] ?? $tokenEmail));
        $reset = DB::table('customer_password_reset_tokens')->where('email', $email)->first();

        if (! $reset || ! str_starts_with($reset->token, 'reset:') || $this->tokenIsExpired($reset, 15) || ! Hash::check($plainTextResetToken, substr($reset->token, 6))) {
            return $this->failure('The password reset session is invalid or has expired.', 400);
        }

        $customer = User::query()->where('email', $email)->where('role', 'customer')->first();

        if (! $customer) {
            return $this->failure('The password reset session is invalid or has expired.', 400);
        }

        $customer->update(['password' => $data['password']]);
        DB::table('customer_password_reset_tokens')->where('email', $email)->delete();
        DB::table('api_access_tokens')->where('user_id', $customer->id)->delete();
        $this->emailTemplates->sendTo($customer->email, 'password-reset-success', 'Your password was reset', 'Hello {{ customer_name }}, your password was reset successfully.', ['customer_name' => $customer->name]);

        return response()->json(['success' => true, 'message' => 'Your password has been reset.', 'data' => null]);
    }

    private function sendVerificationNotification(User $customer): string
    {
        $otp = (string) random_int(1000, 9999);
        DB::table('customer_password_reset_tokens')->updateOrInsert(
            ['email' => $customer->email],
            ['token' => 'otp:'.Hash::make($otp), 'created_at' => now()],
        );

        $verificationUrl = URL::temporarySignedRoute(
            'api.customer.auth.verify-email',
            now()->addMinutes(60),
            ['user' => $customer->id, 'hash' => sha1($customer->email)],
        );

        $this->emailTemplates->sendTo(
            $customer->email,
            'email-verification',
            'Verify your Accessories account - OTP: '.$otp,
            'Hello {{ customer_name }}, your 4-digit verification code is **{{ otp }}**. You can also verify your account using this link within 60 minutes: <a href="{{ verification_url }}">{{ verification_url }}</a>',
            [
                'customer_name' => $customer->name,
                'otp' => $otp,
                'verification_url' => $verificationUrl,
            ],
        );

        return $otp;
    }

    private function sendVerificationLink(User $customer): void
    {
        $this->sendVerificationNotification($customer);
    }

    private function sendPasswordResetOtp(string $email): void
    {
        $customer = User::query()->where('email', $email)->where('role', 'customer')->where('is_active', true)->first();

        if (! $customer) {
            return;
        }

        $otp = (string) random_int(1000, 9999);
        DB::table('customer_password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => 'otp:'.Hash::make($otp), 'created_at' => now()],
        );

        $this->emailTemplates->sendTo(
            $email,
            'password-reset',
            'Your Accessories password reset code',
            'Hello {{ customer_name }}, your 4-digit password reset code is {{ otp }}. It expires in 10 minutes.',
            ['customer_name' => $customer->name, 'otp' => $otp],
        );

    }

    private function passwordOtpResponse(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'If an active customer account matches that email, a verification code has been sent.',
            'data' => null,
        ]);
    }

    private function tokenIsExpired(object $token, int $validForMinutes): bool
    {
        $createdAt = Carbon::parse($token->created_at);

        return $createdAt->isBefore(now()->subMinutes($validForMinutes)) || $createdAt->isFuture();
    }

    /** @return array{id: int, email: string, firstName: string, lastName: string, phone: ?string, gender: ?string, date_of_birth: ?string, avatar: ?string, isEmailVerified: bool} */
    private function customerData(User $customer): array
    {
        [$firstName, $lastName] = array_pad(preg_split('/\s+/', trim($customer->name), 2) ?: [], 2, '');

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $customer->phone,
            'gender' => $customer->gender,
            'date_of_birth' => $customer->date_of_birth?->toDateString(),
            'avatar' => $customer->avatar_path ? '/storage/'.ltrim($customer->avatar_path, '/') : null,
            'isEmailVerified' => $customer->email_verified_at !== null,
            'lastLoginAt' => $customer->last_login_at?->toIso8601String(),
        ];
    }

    /** @param array<string, mixed> $data */
    private function failure(string $message, int $status, array $data = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'data' => $data === [] ? null : $data], $status);
    }
}
