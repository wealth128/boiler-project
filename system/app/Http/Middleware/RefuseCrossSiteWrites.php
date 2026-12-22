<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Step 7h-3: a save or delete sent from another site is refused, even with
 * a valid CSRF token (planning/security.md, section 2). Reading a page is
 * never refused, so a link from elsewhere still opens the system.
 *
 * The browser says where a request comes from:
 * - Sec-Fetch-Site (Chrome, Edge, Firefox): only "same-origin" (this
 *   system's own page) and "none" (typed or bookmarked) may change data.
 *   "same-site" (a neighbour name on the same network domain) and
 *   "cross-site" are refused.
 * - Origin (older browsers): it must be this address exactly (scheme,
 *   name, port). "null" (a file or a sandboxed frame) is refused.
 * - Neither header (scripts, very old browsers): the CSRF token decides,
 *   as before.
 *
 * Runs first in the "web" group, so the answer is always this 403, never
 * a CSRF "page expired".
 */
class RefuseCrossSiteWrites
{
    public const MESSAGE = 'This change was sent from another site, so it was refused.';

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true) || self::fromThisSystem($request)) {
            return $next($request);
        }

        // No path query and no form data: only where it came from.
        Log::warning('Refused a change sent from another site.', [
            'method' => $request->getMethod(),
            'path' => '/'.$request->path(),
            'sec_fetch_site' => mb_substr((string) $request->headers->get('Sec-Fetch-Site'), 0, 40),
            'origin' => mb_substr((string) $request->headers->get('Origin'), 0, 200),
        ]);

        abort(403, self::MESSAGE);
    }

    public static function fromThisSystem(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        if ($site !== null) {
            return in_array(strtolower($site), ['same-origin', 'none'], true);
        }

        $origin = $request->headers->get('Origin');

        if ($origin === null) {
            return true;
        }

        return strtolower(rtrim($origin, '/')) === strtolower($request->getSchemeAndHttpHost());
    }
}
