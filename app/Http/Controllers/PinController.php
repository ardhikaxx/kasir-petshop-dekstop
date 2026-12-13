<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyPinRequest;
use App\Services\PinAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PinController extends Controller
{
    public function __construct(
        protected PinAccessService $pinService
    ) {}

    /**
     * Verify 4-digit PIN and unlock only the requested feature.
     */
    public function verify(VerifyPinRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $feature = $validated['feature'];
        $pin = $validated['pin'];

        if (! $this->pinService->verify($pin)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN yang Anda masukkan salah. Silakan coba lagi.',
                ], 422);
            }

            return back()->with('pin_error', 'PIN yang Anda masukkan salah. Silakan coba lagi.');
        }

        $this->pinService->unlock($request, $feature);

        $redirectUrl = $this->resolveSafeRedirectUrl($request, $feature, $validated['intended_url'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Reset PIN back to the default PIN and lock protected features.
     */
    public function reset(Request $request): RedirectResponse
    {
        $this->pinService->resetToDefault();
        $this->pinService->lockAll($request);

        return back()->with('success', 'PIN akses berhasil direset ke PIN default.');
    }

    /**
     * Restrict post-unlock redirect to the current application host or relative path.
     */
    protected function resolveSafeRedirectUrl(Request $request, string $feature, ?string $intendedUrl): string
    {
        $fallback = route("{$feature}.index");

        if (empty($intendedUrl)) {
            return $fallback;
        }

        if (str_starts_with($intendedUrl, '/') && ! str_starts_with($intendedUrl, '//')) {
            return $intendedUrl;
        }

        $appOrigin = $request->getSchemeAndHttpHost();
        if ($appOrigin !== '' && str_starts_with($intendedUrl, $appOrigin)) {
            return $intendedUrl;
        }

        return $fallback;
    }
}
