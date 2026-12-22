<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (planning/security.md, section 1).
 *
 * - X-Frame-Options SAMEORIGIN: the system can't be shown inside another site's frame.
 * - X-Content-Type-Options nosniff: a browser never guesses a file's type.
 * - Referrer-Policy same-origin: no address of this system is sent to another site.
 * - Content-Security-Policy: the strictest policy that works with Inertia and the
 *   built Vite files. Scripts run only from this server and the one inline script in
 *   resources/views/app.blade.php, which carries a new random nonce on every response,
 *   so injected script text can't run. Styles allow 'unsafe-inline' because the
 *   interface sets style attributes at run time (this does not allow scripts).
 *   Everything loads from this server: no CDN, no external fonts (the app has no
 *   internet). img-src also allows data: and blob: for the logo cropper preview.
 *
 * - Strict-Transport-Security, only when the request came over HTTPS (a browser
 *   ignores it over plain HTTP, and the hospital network may stay on HTTP). It
 *   is ready if the hospital chooses HTTPS: one year, this host only.
 *
 * - No X-Powered-By (Step 7h-3): the PHP version is never told.
 *
 * - Cache-Control "no-store, private" (Step 7h-2): the browser keeps no copy of
 *   a page or data answer, on disk or in its back/forward cache, so the next
 *   person at a shared office PC can't bring one back after Log out. A
 *   response that chose to be cached for a while (max-age or public: the
 *   hospital logo) keeps its own value.
 *
 * A response that already set its own Content-Security-Policy (the logo and
 * signature pictures send a stricter one) keeps it.
 *
 * While "npm run dev" runs (the public/hot file exists, development only), the
 * Vite server is added to the policy so the page still loads.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // A new nonce for this response, picked up by @vite and by the inline script in app.blade.php.
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        // Step 7h-3: never tell the PHP version. PHP itself adds X-Powered-By
        // when php.ini has expose_php on (the Laragon default); Apache's own
        // "Server" header is cut to "Apache" by ServerTokens Prod (write-vhost.ps1).
        header_remove('X-Powered-By');
        $headers->remove('X-Powered-By');

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'same-origin');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', self::policy($nonce, self::devServer()));
        }

        if (! $headers->hasCacheControlDirective('max-age') && ! $headers->hasCacheControlDirective('public')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** The policy text for one response. $devServer is the Vite dev server address, or null. */
    public static function policy(string $nonce, ?string $devServer = null): string
    {
        $dev = $devServer === null ? '' : ' '.$devServer.' '.preg_replace('#^http#', 'ws', $devServer);

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$dev,
            "style-src 'self' 'unsafe-inline'".$dev,
            "img-src 'self' data: blob:",
            "font-src 'self' data:".$dev,
            "connect-src 'self'".$dev,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }

    /** Only in development: the address "npm run dev" writes to public/hot. Never in production. */
    private static function devServer(): ?string
    {
        if (app()->isProduction() || ! Vite::isRunningHot()) {
            return null;
        }

        $url = @file_get_contents(Vite::hotFile());

        if ($url === false || ! preg_match('#^(https?://[^/\s]+)#', trim($url), $match)) {
            return null;
        }

        return $match[1];
    }
}
