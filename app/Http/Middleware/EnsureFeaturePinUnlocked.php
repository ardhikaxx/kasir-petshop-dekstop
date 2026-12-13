<?php

namespace App\Http\Middleware;

use App\Services\PinAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeaturePinUnlocked
{
    public function __construct(
        protected PinAccessService $pinService
    ) {}

    /**
     * Enforce per-feature 4-digit PIN lock and re-lock when navigating away.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if ($routeName !== null && str_starts_with($routeName, 'pin.')) {
            return $next($request);
        }

        $feature = $this->pinService->resolveFeatureFromRoute($routeName);

        if ($feature === null) {
            if ($routeName !== null && $request->isMethod('GET') && ! $request->expectsJson() && ! $request->ajax()) {
                $this->pinService->lockAll($request);
            }

            return $next($request);
        }

        if ($this->pinService->isUnlocked($request, $feature)) {
            $response = $next($request);

            return $this->applyNoCacheHeaders($response);
        }

        $this->pinService->lockAll($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Akses fitur ini dikunci. Masukkan PIN 4 digit terlebih dahulu.',
            ], 423);
        }

        if ($request->isMethod('GET') && $this->pinService->isViewablePageRoute($routeName)) {
            $response = response()->view('pin.locked', [
                'feature' => $feature,
                'featureLabel' => $this->pinService->getFeatureLabel($feature),
                'intendedUrl' => $request->fullUrl(),
            ], 200);

            return $this->applyNoCacheHeaders($response);
        }

        return redirect()->route("{$feature}.index")
            ->with('error', 'Akses fitur ini dikunci. Silakan masukkan PIN 4 digit terlebih dahulu.');
    }

    /**
     * Prevent browsers and Electron WebView from caching protected pages across navigation.
     */
    protected function applyNoCacheHeaders(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return $response;
    }
}
