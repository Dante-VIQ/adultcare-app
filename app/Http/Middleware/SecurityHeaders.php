<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser-side protections to every web response:
 * CSP, clickjacking protection, MIME-sniffing protection, referrer/permissions policy, HSTS,
 * and no-store caching for pages that show private data.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.headers.enabled', true)) {
            return $response;
        }

        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), payment=(), usb=(), geolocation=(self)');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $headers->remove('X-Powered-By');

        if ($request->isSecure() && app()->environment('production')) {
            $hsts = 'max-age=' . config('security.headers.hsts_max_age', 31536000) . '; includeSubDomains';
            if (config('security.headers.hsts_preload')) {
                $hsts .= '; preload';
            }
            $headers->set('Strict-Transport-Security', $hsts);
        }

        if (config('security.csp.enabled', true) && ! $headers->has('Content-Security-Policy')) {
            $name = config('security.csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($name, $this->contentSecurityPolicy());
        }

        // Authenticated pages and anything carrying booking/personal details must not be cached
        // by browsers or shared proxies (and must not be reachable via the back button after logout).
        if ($request->user() || $request->is('booking/confirm/*', 'admin/*', 'Admin/*', 'dashboard', 'profile')) {
            $headers->remove('Cache-Control');
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $c = config('security.csp');

        $connect = $c['connect_src'];
        $script = $c['script_src'];

        // Vite dev server (hot reload) in local development only.
        if (app()->environment('local')) {
            $dev = ['http://localhost:5173', 'http://127.0.0.1:5173'];
            $script = array_merge($script, $dev);
            $connect = array_merge($connect, $dev, ['ws://localhost:5173', 'ws://127.0.0.1:5173']);
            $c['style_src'] = array_merge($c['style_src'], $dev);
            $c['img_src'] = array_merge($c['img_src'], $dev);

            $hotFile = public_path('hot');
            if (is_readable($hotFile)) {
                $hotUrl = trim((string) file_get_contents($hotFile));
                $parts = parse_url($hotUrl);
                $scheme = $parts['scheme'] ?? null;
                $host = $parts['host'] ?? null;
                $port = $parts['port'] ?? null;

                // Bracketed IPv6 origins are not accepted as CSP source entries by browsers.
                if ($scheme === 'http' || $scheme === 'https') {
                    if ($host && $host !== '::1' && $host !== '[::1]') {
                        $origin = $scheme . '://' . $host . ($port ? ':' . $port : '');
                        $script = array_merge($script, [$origin]);
                        $connect = array_merge($connect, [$origin]);
                        $c['style_src'] = array_merge($c['style_src'], [$origin]);
                        $c['img_src'] = array_merge($c['img_src'], [$origin]);

                        $wsScheme = $scheme === 'https' ? 'wss' : 'ws';
                        $connect = array_merge($connect, [$wsScheme . '://' . $host . ($port ? ':' . $port : '')]);
                    }
                }
            }
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $script,
            'style-src' => $c['style_src'],
            'font-src' => $c['font_src'],
            'img-src' => $c['img_src'],
            'connect-src' => $connect,
            'frame-src' => $c['frame_src'],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'manifest-src' => ["'self'"],
            'worker-src' => ["'self'", 'blob:'],
        ];

        $parts = [];
        foreach ($directives as $name => $values) {
            $parts[] = $name . ' ' . implode(' ', array_unique($values));
        }

        if (app()->environment('production')) {
            $parts[] = 'upgrade-insecure-requests';
        }

        if (! empty($c['report_uri'])) {
            $parts[] = 'report-uri ' . $c['report_uri'];
        }

        return implode('; ', $parts);
    }
}
