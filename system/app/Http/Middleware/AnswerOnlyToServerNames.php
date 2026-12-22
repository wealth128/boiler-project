<?php

namespace App\Http\Middleware;

use App\Services\HttpsCertificates;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Step 7h-3: on the server, the system answers only to its own names: the
 * names and addresses in its server certificate (computer name, full and
 * short Windows names, HTTPS_EXTRA_NAMES, localhost, 127.0.0.1 and its IP
 * addresses, Step 7h), plus localhost, 127.0.0.1, [::1] and the APP_URL name.
 * Any other name in the request (a made-up Host header, or a name some
 * other DNS entry points here) gets a short "421 Misdirected Request" text,
 * never a page, and no address is ever built from that name.
 *
 * Only in production and only when the certificate can be read: a
 * development PC, the tests and a server without HTTPS are not limited, so
 * nobody is locked out by a missing or damaged certificate (System health
 * shows that problem). A renewed certificate (renew-cert.bat) is used at once.
 *
 * A global middleware after SecurityHeaders, so the 421 still carries the
 * security headers and Cache-Control: no-store.
 */
class AnswerOnlyToServerNames
{
    public const MESSAGE = 'This address is not one of this server\'s names. Use the address or desktop shortcut the custodian gave you.';

    public function __construct(private HttpsCertificates $certificates) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction()) {
            return $next($request);
        }

        $hosts = $this->certificates->serverHosts();

        if ($hosts === null) {
            return $next($request);
        }

        $own = [...$hosts, 'localhost', '127.0.0.1', '::1', strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))];
        $host = strtolower(trim($request->getHost(), '[]'));

        if (in_array($host, $own, true)) {
            return $next($request);
        }

        return response(self::MESSAGE, 421, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
