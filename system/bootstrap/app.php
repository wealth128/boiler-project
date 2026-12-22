<?php

use App\Http\Middleware\AnswerOnlyToServerNames;
use App\Http\Middleware\EndSessionAtDailyCutoff;
use App\Http\Middleware\EndSessionWhenAccessRemoved;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RefuseCrossSiteWrites;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Security headers on every response, also the health check and error pages.
        $middleware->append(SecurityHeaders::class);

        // On the server, answer only to the names in the certificate (Step 7h-3).
        // After SecurityHeaders, so its short 421 answer still carries them.
        $middleware->append(AnswerOnlyToServerNames::class);

        // Before "auth": a user moved to Trash no longer loads, and "auth"
        // would send them to login without saying why.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EndSessionWhenAccessRemoved::class);

        // A save or delete sent from another site: refused first, before the
        // session and the CSRF check (Step 7h-3).
        $middleware->web(prepend: [
            RefuseCrossSiteWrites::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // At most AppServiceProvider::SAVES_PER_MINUTE saves and deletes a
            // minute per user (Step 7h-3). Inside Inertia, so its "wait" answer
            // keeps the person on the form.
            'throttle:saves',
            // Deactivated / locked / in Trash. Moved before "auth" by the
            // priority list below.
            EndSessionWhenAccessRemoved::class,
            // After Inertia, so their redirects to /login work on form submits:
            // the 8:00 PM cutoff, then a temporary password (only "Choose your
            // new password" opens).
            EndSessionAtDailyCutoff::class,
            RequirePasswordChange::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Friendly error pages (pages/errors/error.tsx) instead of Laravel's
        // plain ones. 500 and 503 keep Laravel's debug page while APP_DEBUG
        // is on, so developers still see the error. JSON requests (the
        // patient search) keep their JSON answer.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $friendly = [403, 404, 413, 419, 429, 500, 503];

            // A limiter that wrote its own answer (the "saves" limit, Step 7h-3) keeps it.
            if ($e instanceof HttpResponseException) {
                return $response;
            }

            // Too many requests: a short JSON message for the patient search.
            if ($status === 429 && $request->expectsJson()) {
                return response()->json(['message' => 'Too many requests, wait a minute.'], 429, array_filter([
                    'Retry-After' => $response->headers->get('Retry-After'),
                ]));
            }

            if (! in_array($status, $friendly, true) || $request->expectsJson()) {
                return $response;
            }

            if (in_array($status, [500, 503], true) && config('app.debug')) {
                return $response;
            }

            // Session expired (old CSRF token): back to the form with a toast.
            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'The page expired. Please try again.']);

                return back();
            }

            // Only a 403 reason from our own Policies is shown, e.g. "This
            // month is closed...". Laravel's generic denial text is dropped.
            // A 404 message can name tables and IDs, and a 500 message can
            // hold anything, so those are never shown.
            $message = $status === 403 ? $e->getMessage() : '';

            // A file bigger than the server accepts (a picture or an import file). Our own text.
            if ($status === 413) {
                $message = 'The file is too large. A picture must be 1 MB or smaller, an import file 2 MB or smaller.';
            }

            // Too many Print / PDF / Excel requests in a minute.
            if ($status === 429) {
                $message = 'Too many requests, wait a minute and try again.';
            }

            if ($message === 'This action is unauthorized.') {
                $message = '';
            }

            $page = Inertia::render('errors/error', [
                'status' => $status,
                'message' => $message !== '' ? $message : null,
            ])
                ->toResponse($request)
                ->setStatusCode($status);

            // Keep "wait this long" on a 429, for browsers and scripts.
            if ($status === 429 && $response->headers->has('Retry-After')) {
                $page->headers->set('Retry-After', (string) $response->headers->get('Retry-After'));
            }

            return $page;
        });
    })->create();
