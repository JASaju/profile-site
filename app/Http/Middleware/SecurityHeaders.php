<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // HTTPS Enforcement - Production Only
        if (
            app()->environment('production') &&
            config('security.force_https', false) &&
            ! $request->isSecure()
        ) {
            return redirect()->secure(
                $request->getRequestUri(),
                308
            );
        }

        // Generate CSP Nonce
        $nonce = base64_encode(random_bytes(18));

        $request->attributes->set('csp_nonce', $nonce);

        View::share('cspNonce', $nonce);

        // Laravel Vite Nonce Support
        Vite::useCspNonce($nonce);

        // Process Request
        $response = $next($request);

        // Standard Security Headers
        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'X-Frame-Options',
            'SAMEORIGIN'
        );

        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        $response->headers->set(
            'Permissions-Policy',
            'camera=(), geolocation=(), microphone=(), payment=(), usb=()'
        );

        $response->headers->set(
            'X-Permitted-Cross-Domain-Policies',
            'none'
        );

        $response->headers->set(
            'Cross-Origin-Opener-Policy',
            'same-origin'
        );

        // Content Security Policy
        $response->headers->set(
            'Content-Security-Policy',
            $this->contentSecurityPolicy($nonce)
        );

        // Remove Server Information
        $response->headers->remove('X-Powered-By');

        // Protect Sensitive Pages from Search Engines
        if (
            $request->is('admin', 'admin/*', 'login', 'chat')
        ) {
            $response->headers->set(
                'X-Robots-Tag',
                'noindex, nofollow'
            );
        }

        // Prevent Sensitive Chat Data from Being Cached
        if ($request->is('chat', 'chat/*')) {
            $response->headers->set(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
        }

        // Security Rate Limit Logging
        if ($response->getStatusCode() === 429) {
            Log::notice('security.rate_limited', [
                'event' => 'security.rate_limited',
                'source_ip' => $request->ip(),
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
            ]);
        }

        // HSTS - Production HTTPS Only
        if (
            app()->environment('production') &&
            $request->isSecure() &&
            config('security.hsts_enabled', false)
        ) {
            $maxAge = max(
                0,
                (int) config('security.hsts_max_age', 31536000)
            );

            $response->headers->set(
                'Strict-Transport-Security',
                "max-age={$maxAge}; includeSubDomains"
            );
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $connectSources = config(
            'security.csp_connect_src',
            ["'self'"]
        );

        $scriptSources = config(
            'security.csp_script_src',
            [
                "'self'",
                'https://cdn.jsdelivr.net',
            ]
        );

        $styleSources = config(
            'security.csp_style_src',
            [
                "'self'",
                "'unsafe-inline'",
                'https://cdn.jsdelivr.net',
                'https://fonts.googleapis.com',
            ]
        );

        $fontSources = config(
            'security.csp_font_src',
            [
                "'self'",
                'data:',
                'https://fonts.gstatic.com',
                'https://cdn.jsdelivr.net',
            ]
        );

        $imageSources = config(
            'security.csp_img_src',
            [
                "'self'",
                'data:',
                'blob:',
                'https:',
            ]
        );

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
            "script-src 'self' 'nonce-{$nonce}' "
                . implode(' ', $scriptSources),
            "style-src " . implode(' ', $styleSources),
            "font-src " . implode(' ', $fontSources),
            "img-src " . implode(' ', $imageSources),
            "connect-src " . implode(' ', $connectSources),
            "upgrade-insecure-requests",
        ]);
    }
}
