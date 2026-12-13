<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PinAccessService
{
    public const string SETTING_KEY = 'feature_pin_hash';

    public const string SESSION_KEY = 'pin_unlocked_feature';

    private const string DEFAULT_PIN = '2121';

    /**
     * Map of protected feature keys to display labels.
     *
     * @var array<string, string>
     */
    public const array PROTECTED_FEATURES = [
        'products' => 'Manajemen Produk',
        'categories' => 'Kategori',
        'inventory' => 'Stok',
        'expenses' => 'Modal',
        'services' => 'Layanan',
        'reports' => 'Laporan',
        'settings' => 'Pengaturan',
        'backup' => 'Backup',
    ];

    /**
     * Protected routes that return files or JSON rather than HTML pages.
     *
     * @var list<string>
     */
    private const array NON_PAGE_ROUTES = [
        'settings.printers',
        'backup.download',
        'backup.export-json',
        'backup.export-csv',
    ];

    /**
     * Verify whether the provided 4-digit PIN matches the active PIN.
     */
    public function verify(string $pin): bool
    {
        if (! preg_match('/^\d{4}$/', $pin)) {
            return false;
        }

        $storedHash = Setting::get(self::SETTING_KEY);

        if (empty($storedHash)) {
            return hash_equals(self::DEFAULT_PIN, $pin);
        }

        return Hash::check($pin, (string) $storedHash);
    }

    /**
     * Update the active 4-digit PIN.
     */
    public function updatePin(string $newPin): void
    {
        Setting::set(self::SETTING_KEY, Hash::make($newPin));
    }

    /**
     * Reset the active PIN back to the default PIN.
     */
    public function resetToDefault(): void
    {
        Setting::set(self::SETTING_KEY, Hash::make(self::DEFAULT_PIN));
    }

    /**
     * Resolve the protected feature key from a route name, or null if unprotected.
     */
    public function resolveFeatureFromRoute(?string $routeName): ?string
    {
        if (empty($routeName)) {
            return null;
        }

        $prefix = strstr($routeName, '.', true) ?: $routeName;

        return array_key_exists($prefix, self::PROTECTED_FEATURES) ? $prefix : null;
    }

    /**
     * Determine whether a protected route renders an HTML page.
     */
    public function isViewablePageRoute(?string $routeName): bool
    {
        if (empty($routeName)) {
            return false;
        }

        return ! in_array($routeName, self::NON_PAGE_ROUTES, true);
    }

    /**
     * Check if a feature key is valid and protected.
     */
    public function isValidFeature(string $feature): bool
    {
        return array_key_exists($feature, self::PROTECTED_FEATURES);
    }

    /**
     * Get the Indonesian display label for a protected feature.
     */
    public function getFeatureLabel(string $feature): string
    {
        return self::PROTECTED_FEATURES[$feature] ?? 'Menu Terproteksi';
    }

    /**
     * Check if the given feature is currently unlocked in the request session.
     */
    public function isUnlocked(Request $request, string $feature): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        return $request->session()->get(self::SESSION_KEY) === $feature;
    }

    /**
     * Unlock only the given feature in the current session.
     */
    public function unlock(Request $request, string $feature): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $feature);
        }
    }

    /**
     * Clear any unlocked feature from the session.
     */
    public function lockAll(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::SESSION_KEY);
        }
    }
}
