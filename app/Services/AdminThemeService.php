<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AdminThemeService
{
    public const THEME_LUXURY = 'luxury';

    public const THEME_SHESTYLE = 'shestyle'; // Alias to luxury for backwards compatibility

    public const THEME_SAAS = 'saas';

    public const THEME_GLASS = 'glass';

    public const THEME_EDITORIAL = 'editorial';

    public const THEME_DEFAULT = 'default';

    public const SUPPORTED_THEMES = [
        self::THEME_SHESTYLE => [
            'key' => self::THEME_SHESTYLE,
            'alias' => self::THEME_LUXURY,
            'name' => 'Accessories Brand – Monochrome & Forest Lime',
            'short_name' => 'Accessories Studio',
            'tagline' => 'Official Storefront Palette (Black, Crisp White & Forest Lime)',
            'description' => 'Official brand theme matching the storefront UI: Pure black navigation, forest green & lime accents, crisp white cards, and bold geometric typography.',
            'badge' => 'Official Brand Theme',
            'accent_color' => '#1F4D1A',
            'bg_color' => '#FFFFFF',
            'sidebar_color' => '#000000',
            'font' => 'Inter & Montserrat',
            'style_class' => 'ss-theme-shestyle ss-theme-luxury',
        ],
        self::THEME_SAAS => [
            'key' => self::THEME_SAAS,
            'alias' => self::THEME_SAAS,
            'name' => 'Template 2 – Modern SaaS Admin',
            'short_name' => 'Modern SaaS',
            'tagline' => 'High-Performance E-commerce Cloud Platform',
            'description' => 'A clean, commercial SaaS interface with deep obsidian slate navigation, crisp neutral surfaces, vibrant electric indigo & violet accents, geometric typography, structured tables, and sleek metric cards.',
            'badge' => 'Modern SaaS',
            'accent_color' => '#4F46E5',
            'bg_color' => '#F8FAFC',
            'sidebar_color' => '#0F172A',
            'font' => 'Inter & Poppins',
            'style_class' => 'ss-theme-saas',
        ],
        self::THEME_GLASS => [
            'key' => self::THEME_GLASS,
            'alias' => self::THEME_GLASS,
            'name' => 'Template 3 – Futuristic Glass Admin',
            'short_name' => 'Futuristic Glass',
            'tagline' => 'Next-Gen Translucent Spatial Interface',
            'description' => 'A modern spatial glassmorphism interface with subtle frosted navigation, translucent floating surfaces, ambient neon cyan & emerald glowing indicators, luminous widgets, and balanced contrast without visual distraction.',
            'badge' => 'Futuristic Glass',
            'accent_color' => '#06B6D4',
            'bg_color' => '#0B1120',
            'sidebar_color' => 'rgba(15, 23, 42, 0.85)',
            'font' => 'Poppins & Modern Sans',
            'style_class' => 'ss-theme-glass',
        ],
        self::THEME_EDITORIAL => [
            'key' => self::THEME_EDITORIAL,
            'alias' => self::THEME_EDITORIAL,
            'name' => 'Template 4 – Minimal Editorial Admin',
            'short_name' => 'Minimal Editorial',
            'tagline' => 'High-Fashion Editorial Monochrome Aesthetic',
            'description' => 'A clean, high-fashion editorial design inspired by luxury print magazines. Spacious monochrome surfaces, bold serif headlines, razor-thin structured borders, subtle blush rose accents, and editorial photography cards.',
            'badge' => 'Minimal Editorial',
            'accent_color' => '#18181B',
            'bg_color' => '#FFFFFF',
            'sidebar_color' => '#111111',
            'font' => 'Playfair Display & Sans',
            'style_class' => 'ss-theme-editorial',
        ],
        self::THEME_DEFAULT => [
            'key' => self::THEME_DEFAULT,
            'alias' => self::THEME_DEFAULT,
            'name' => 'Default Filament Theme',
            'short_name' => 'Filament Core',
            'tagline' => 'Original Filament 5 Framework Fallback',
            'description' => 'The standard, unaltered Filament 5 admin panel experience with default slate/blue colors, standard navigation, traditional forms, and tabular data presentations as a clean rollback option.',
            'badge' => 'Classic Fallback',
            'accent_color' => '#2563EB',
            'bg_color' => '#F8FAFC',
            'sidebar_color' => '#0F172A',
            'font' => 'Poppins',
            'style_class' => 'ss-theme-default',
        ],
    ];

    /**
     * Normalize theme keys (e.g. 'luxury' maps to 'shestyle').
     */
    public static function normalizeThemeKey(string $theme): string
    {
        if ($theme === self::THEME_LUXURY || $theme === self::THEME_DEFAULT) {
            return self::THEME_SHESTYLE;
        }

        return array_key_exists($theme, self::SUPPORTED_THEMES) ? $theme : self::THEME_SHESTYLE;
    }

    /**
     * Get the active theme for the current admin user or session.
     * Defaults to Luxury Boutique (shestyle / #C41E5E).
     */
    public static function getCurrentTheme(?User $user = null): string
    {
        if ($user === null) {
            try {
                $user = Auth::user();
            } catch (\Throwable) {
                $user = null;
            }
        }

        // 1. Check per-admin saved preference in settings
        if ($user !== null) {
            try {
                $userTheme = Setting::query()
                    ->where('key', 'admin_theme_user_'.$user->id)
                    ->where('is_pending', false)
                    ->value('value');

                if (filled($userTheme)) {
                    $normalized = self::normalizeThemeKey($userTheme);
                    if (array_key_exists($normalized, self::SUPPORTED_THEMES)) {
                        return $normalized;
                    }
                }
            } catch (\Throwable) {
                // Table might not exist yet during migrations
            }
        }

        // 2. Check session preference
        try {
            $sessionTheme = session('admin_theme');
            if (filled($sessionTheme)) {
                $normalized = self::normalizeThemeKey($sessionTheme);
                if (array_key_exists($normalized, self::SUPPORTED_THEMES)) {
                    return $normalized;
                }
            }
        } catch (\Throwable) {
            // Session not initialized yet
        }

        // 3. Check cookie preference
        try {
            $cookieTheme = request()->cookie('admin_theme');
            if (filled($cookieTheme)) {
                $normalized = self::normalizeThemeKey($cookieTheme);
                if (array_key_exists($normalized, self::SUPPORTED_THEMES)) {
                    return $normalized;
                }
            }
        } catch (\Throwable) {
            // Request not initialized
        }

        // 4. Check global store setting
        try {
            $globalTheme = Setting::query()
                ->where('key', 'admin_theme')
                ->where('is_pending', false)
                ->value('value');

            if (filled($globalTheme)) {
                $normalized = self::normalizeThemeKey($globalTheme);
                if (array_key_exists($normalized, self::SUPPORTED_THEMES)) {
                    return $normalized;
                }
            }
        } catch (\Throwable) {
            // Table might not exist yet during migrations
        }

        // Default to Custom SheStyle Luxury Boutique theme
        return self::THEME_SHESTYLE;
    }

    /**
     * Save the theme preference for the current admin and globally.
     */
    public static function setTheme(string $theme, ?User $user = null): void
    {
        $theme = self::normalizeThemeKey($theme);

        $user ??= Auth::user();

        session(['admin_theme' => $theme]);

        if ($user !== null) {
            Setting::query()->updateOrCreate(
                ['key' => 'admin_theme_user_'.$user->id],
                ['value' => $theme, 'is_pending' => false]
            );
        }

        Setting::query()->updateOrCreate(
            ['key' => 'admin_theme'],
            ['value' => $theme, 'is_pending' => false]
        );
    }

    /**
     * Cycle or toggle between themes.
     */
    public static function toggleTheme(?User $user = null): string
    {
        $current = self::getCurrentTheme($user);
        $keys = [self::THEME_SHESTYLE, self::THEME_SAAS, self::THEME_GLASS, self::THEME_EDITORIAL, self::THEME_DEFAULT];
        $currentIndex = array_search($current, $keys, true);
        $nextIndex = ($currentIndex === false || $currentIndex === count($keys) - 1) ? 0 : $currentIndex + 1;
        $nextTheme = $keys[$nextIndex];

        self::setTheme($nextTheme, $user);

        return $nextTheme;
    }

    /**
     * Check if the Custom SheStyle Luxury theme is active.
     */
    public static function isSheStyleTheme(?User $user = null): bool
    {
        return self::getCurrentTheme($user) === self::THEME_SHESTYLE;
    }

    /**
     * Get theme details array.
     */
    public static function getThemeDetails(string $theme): array
    {
        $key = self::normalizeThemeKey($theme);

        return self::SUPPORTED_THEMES[$key] ?? self::SUPPORTED_THEMES[self::THEME_SHESTYLE];
    }
}
