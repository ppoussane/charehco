<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the site is private (config chareharch.private, SITE_PRIVATE in .env), only the admin sees it.
 * Everyone else gets the sign-in pages and nothing more, and anyone else who signs in is signed out again.
 */
class PrivateSite
{
    /**
     * What anyone may use while the site is private: signing in (password, two-factor code or passkey),
     * resetting a forgotten password, and the language switch on those pages.
     */
    private const OPEN_ROUTES = [
        'login', 'login.store', 'logout',
        'two-factor.login', 'two-factor.login.store',
        'passkey.login-options', 'passkey.login', 'well-known.passkeys',
        'password.request', 'password.email', 'password.reset', 'password.update',
        'locale.switch',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('chareharch.private')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user?->isAdmin()) {
            return $next($request);
        }

        if ($user) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? $this->refusal()
                : redirect()->route('login')->with('status', __('Only the site admin can sign in for now.'));
        }

        if ($request->routeIs(...self::OPEN_ROUTES)) {
            return $next($request);
        }

        return $request->expectsJson() ? $this->refusal() : redirect()->guest(route('login'));
    }

    private function refusal(): Response
    {
        return response()->json(['message' => __('Only the site admin can sign in for now.')], 403);
    }
}
