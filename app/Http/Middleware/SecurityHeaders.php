<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Force HTTPS in production
        if (
            config('security.force_https') &&
            ! $request->isSecure()
        ) {
            return redirect()->secure(
                $request->getRequestUri(),
                308
            );
        }

        // CSP Nonce
        $nonce = base64_encode(random_bytes(18));

        $request->attributes->set('csp_nonce', $nonce);

        View::share('cspNonce', $nonce);

        // Process Request
        $response = $next($request);

        // Security Headers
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

        // Protect Sensitive Pages
        if ($request->is('admin', 'admin/*', 'login', 'chat')) {
            $response->headers->set(
                'X-Robots-Tag',
                'noindex, nofollow'
            );
        }

        // Protect Chat
        if ($request->is('chat')) {
            $response->headers->set(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
        }

        // Rate Limit Logging
        if ($response->getStatusCode() === 429) {
            Log::channel('security')->notice(
                'security.rate_limited',
                [
                    'event' => 'security.rate_limited',
                    'source_ip' => $request->ip(),
                    'method' => $request->method(),
                    'route' => Str::limit(
                        (string) $request->route()?->getName(),
                        100,
                        ''
                    ),
                ]
            );
        }

        // HSTS - HTTPS Only
        if (
            $request->isSecure() &&
            config('security.hsts_enabled')
        ) {
            $maxAge = max(
                0,
                (int) config(
                    'security.hsts_max_age',
                    31536000
                )
            );

            $response->headers->set(
                'Strict-Transport-Security',
                "max-age={$maxAge}; includeSubDomains"
            );
        }

        return $response;
    }

    private function contentSecurityPolicy(
        string $nonce
    ): string {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src 'self' https://cdn.jsdelivr.net 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
            "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data: blob: https:",
            "connect-src 'self'",
            "upgrade-insecure-requests",
        ]);
    }
}
