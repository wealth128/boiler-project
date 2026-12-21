<?php

namespace App\Providers;

use App\Actions\Fortify\AuthenticateUser;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;

/**
 * Fortify handles login, logout and password confirmation only. Sign-up,
 * reset by email, email verification, two-factor and passkeys are off
 * (config/fortify.php).
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // After login, go to the role's landing page (Role::landingRoute()),
        // or to "Choose your new password" after a temporary password.
        // A page asked for before login is not reopened: on a shared PC it
        // may belong to the previous user's role.
        $this->app->instance(LoginResponse::class, new class implements LoginResponse
        {
            public function toResponse($request)
            {
                /** @var User $user */
                $user = $request->user();

                if ($request->wantsJson()) {
                    return new JsonResponse(['two_factor' => false]);
                }

                // A temporary password must be replaced first (RequirePasswordChange).
                return redirect()->route($user->must_change_password ? 'password.choose' : $user->role->landingRoute());
            }
        });

        // After Log out: Fortify's own answer, plus "drop the history key"
        // for the next page the browser gets (the Log in page). Earlier pages
        // in the tab's history can then no longer be shown with Back
        // (HandleInertiaRequests::handle()). Runs after Fortify has ended the
        // session, so the flag is kept in the new, signed-out session.
        $this->app->instance(LogoutResponse::class, new class implements LogoutResponse
        {
            public function toResponse($request)
            {
                Inertia::clearHistory();

                return $request->wantsJson()
                    ? new JsonResponse('', 204)
                    : redirect(Fortify::redirects('logout', '/'));
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureViews();
        $this->configureRateLimiting();

        // Username + password, 5-wrong-password lock, audit entries.
        Fortify::authenticateUsing(fn (Request $request) => app(AuthenticateUser::class)($request));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            // The Log in page always drops the history key, whatever ended the
            // session: Log out, the 8:00 PM sign-out, removed access, and also a
            // session ended by a password reset (UserSessions) or emptied by a
            // restore. Back then can't show the previous user's pages.
            Inertia::clearHistory();

            return Inertia::render('auth/login', [
                'status' => $request->session()->get('status'),
            ]);
        });

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     *
     * 10 tries per minute per username + IP. This is set above the 5-wrong-
     * password account lock, so a user sees the clear "account locked"
     * message instead of a generic "too many attempts" one.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            // A username sent as a list (username[]=x) is not text: it gets the plain IP key,
            // and the login form's own validation then refuses it with a message.
            $typed = $request->input(Fortify::username());
            $throttleKey = Str::transliterate(Str::lower(is_string($typed) ? $typed : '').'|'.$request->ip());

            return Limit::perMinute(10)->by($throttleKey);
        });
    }
}
