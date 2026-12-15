<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminThemeController extends Controller
{
    public function switch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'string', 'in:shestyle,luxury,saas,glass,editorial,default'],
        ]);

        $normalizedTheme = AdminThemeService::normalizeThemeKey($data['theme']);
        $user = Auth::user();
        AdminThemeService::setTheme($normalizedTheme, $user);

        $cookie = cookie('admin_theme', $normalizedTheme, 60 * 24 * 365, '/', null, false, false);

        return response()->json([
            'success' => true,
            'theme' => $normalizedTheme,
            'message' => 'Theme preference saved successfully.',
        ])->withCookie($cookie);
    }
}
