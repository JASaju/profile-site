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
        // HTTPS enforcement (production only, off by default)
        if (
            app()->environment('production') &&
            config('security.force_https', false) &&
            ! $request->isSecure()
        ) {
            return redirect()->secure($request->getRequestUri(), 308);
        }

        $nonce = base64_encode(random_bytes(18));
        $request->attributes->set('csp_nonce', $nonce);
        View::share('cspNonce', $nonce);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), geolocation=(), microphone=(), payment=(), usb=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        $response->headers->remove('X-Powered-By');

        if ($request->is('admin', 'admin/*', 'login', 'chat')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->is('chat', 'chat/*')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        if ($response->getStatusCode() === 429) {
            Log::notice('security.rate_limited', [
                'event' => 'security.rate_limited',
                'source_ip' => $request->ip(),
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
            ]);
        }

        // HSTS (also checks the header set by the HTTPS proxy)
        if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $connectSources = config('security.csp_connect_src', ["'self'"]);

        $scriptSources = config('security.csp_script_src', [
            "'self'",
            'https://cdn.jsdelivr.net',
        ]);

        $styleSources = config('security.csp_style_src', [
            "'self'",
            "'unsafe-inline'",
            'https://cdn.jsdelivr.net',
            'https://fonts.googleapis.com',
        ]);

        $fontSources = config('security.csp_font_src', [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
            'https://cdn.jsdelivr.net',
        ]);

        $imageSources = config('security.csp_img_src', [
            "'self'",
            'data:',
            'blob:',
            'https:',
        ]);

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
            "script-src 'self' 'nonce-{$nonce}' " . implode(' ', $scriptSources),
            'style-src ' . implode(' ', $styleSources),
            'font-src ' . implode(' ', $fontSources),
            'img-src ' . implode(' ', $imageSources),
            'connect-src ' . implode(' ', $connectSources),
            'upgrade-insecure-requests',
        ]);
    }
}
