<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdminApiToken
{
    /**
     * Handle an incoming request.
     * Supports both stateless Bearer token auth and stateful session auth.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if ($plainTextToken) {
            $token = DB::table('api_access_tokens')
                ->where('token_hash', hash('sha256', $plainTextToken))
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->first();

            if (! $token) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            $user = User::query()->find($token->user_id);

            if (! $user || ! $user->is_active || ! in_array($user->role, ['admin', 'staff'], true)) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            DB::table('api_access_tokens')->where('id', $token->id)->update([
                'last_used_at' => now(),
                'updated_at' => now(),
            ]);

            $request->setUserResolver(fn (): User => $user);
            $request->attributes->set('admin_api_token_id', $token->id);
            $request->attributes->set('admin_auth_mode', 'stateless');

            return $next($request);
        }

        // Stateful session fallback (cookie-based web/Filament session)
        $sessionUser = Auth::guard('web')->user();

        if ($sessionUser instanceof User && $sessionUser->is_active && in_array($sessionUser->role, ['admin', 'staff'], true)) {
            $request->setUserResolver(fn (): User => $sessionUser);
            $request->attributes->set('admin_auth_mode', 'stateful');

            return $next($request);
        }

        return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
    }
}
