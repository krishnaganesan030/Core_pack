<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminApiAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->is_active || ! in_array($user->role, ['admin', 'staff'], true)) {
            return response()->json(['success' => false, 'message' => 'The provided admin credentials are incorrect.'], 401);
        }

        $plainTextToken = Str::random(64);
        DB::table('api_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => $credentials['device_name'] ?? 'admin-api',
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sessionActive = false;
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $sessionActive = true;
        }

        return response()->json([
            'success' => true,
            'message' => 'Admin signed in successfully.',
            'data' => [
                'auth_mode' => $sessionActive ? 'stateless_and_stateful' : 'stateless',
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'session_active' => $sessionActive,
                'expires_at' => now()->addDays(30)->toIso8601String(),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Authenticated admin retrieved successfully.',
            'data' => [
                'auth_mode' => $request->attributes->get('admin_auth_mode', 'stateless'),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($tokenId = $request->attributes->get('admin_api_token_id')) {
            DB::table('api_access_tokens')->where('id', $tokenId)->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['success' => true, 'message' => 'Admin signed out successfully.', 'data' => null]);
    }
}
