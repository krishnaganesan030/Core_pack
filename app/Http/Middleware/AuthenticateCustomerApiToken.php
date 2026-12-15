<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCustomerApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (! $plainTextToken) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.', 'data' => null], 401);
        }

        $token = DB::table('api_access_tokens')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $token) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.', 'data' => null], 401);
        }

        $customer = User::query()->find($token->user_id);

        if (! $customer || ! $customer->is_active || $customer->role !== 'customer' || ! $customer->email_verified_at) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.', 'data' => null], 401);
        }

        DB::table('api_access_tokens')->where('id', $token->id)->update([
            'last_used_at' => now(),
            'updated_at' => now(),
        ]);

        $request->setUserResolver(fn (): User => $customer);
        $request->attributes->set('customer_api_token_id', $token->id);

        return $next($request);
    }
}
