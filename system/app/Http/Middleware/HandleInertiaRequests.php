<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Services\AdminAlerts;
use App\Services\HospitalSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /** Session key of the value shared as auth.loginAt. */
    public const LOGIN_AT_KEY = 'login_at';

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Step 7h-2, the Back button on a shared PC: Inertia keeps every page's
     * data (patients, diagnoses, reports) in the browser history of the tab.
     * Here it is stored there encrypted, with a key kept in that tab only.
     * Log out, the 8:00 PM sign-out, removed access and the Log in page drop
     * the key (Inertia::clearHistory()), so Back can no longer show an earlier
     * page: Inertia asks the server for it, and a signed-out browser gets the
     * Log in page.
     *
     * Only where the browser can encrypt (see browserCanEncryptHistory()).
     * Set on every request, because the response factory is shared.
     *
     * @return Response
     */
    public function handle(Request $request, Closure $next)
    {
        Inertia::encryptHistory(self::browserCanEncryptHistory($request));

        return parent::handle($request, $next);
    }

    /**
     * True when the browser treats this address as a secure context, the only
     * place it gives scripts window.crypto.subtle: https, or this PC by
     * localhost, *.localhost, 127.x.x.x or [::1] (the developer PC). Asked to
     * encrypt without it, Inertia's browser code stops updating the address
     * bar and history, so on plain http to another PC the history is left
     * unencrypted. Since Step 7h the server answers port 80 only with a
     * redirect to https.
     */
    public static function browserCanEncryptHistory(Request $request): bool
    {
        if ($request->isSecure()) {
            return true;
        }

        $host = strtolower(trim($request->getHost(), '[]'));

        return $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || $host === '::1'
            || preg_match('/^127\.\d{1,3}\.\d{1,3}\.\d{1,3}$/', $host) === 1;
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // The warning bars, read once per page from the 60-second cache (AdminAlerts).
        $alerts = null;
        $adminAlerts = function () use (&$alerts): array {
            return $alerts ??= app(AdminAlerts::class)->current();
        };

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $this->authUser($request),
                'loginAt' => $this->loginAt($request),
            ],
            'hospital' => fn (): array => $this->hospital($request),
            // Backup warnings and the failed audit clean-up at the top of every page: Admin only.
            'backupAlerts' => fn (): array => $request->user()?->role === Role::Admin ? $adminAlerts()['alerts'] : [],
            // Red bar when the scheduler stopped (no backup, no 8 PM sign-out): Admin only.
            'schedulerAlert' => fn (): ?string => $request->user()?->role === Role::Admin ? $adminAlerts()['scheduler'] : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** The sign-in time with a random tail, so two sign-ins never share a value. */
    public static function newLoginAt(): string
    {
        return now()->format('Y-m-d\TH:i:s.u').'-'.Str::lower(Str::random(6));
    }

    /**
     * A value that is new on every sign-in, or null when nobody is signed in.
     * The browser stores it with a closed red warning bar: a different value
     * means a new sign-in, so the bar shows again. A session that began
     * before this existed gets its first value now.
     */
    private function loginAt(Request $request): ?string
    {
        if ($request->user() === null || ! $request->hasSession()) {
            return null;
        }

        $session = $request->session();

        if (! $session->has(self::LOGIN_AT_KEY)) {
            $session->put(self::LOGIN_AT_KEY, self::newLoginAt());
        }

        return (string) $session->get(self::LOGIN_AT_KEY);
    }

    /**
     * Only what the menu and top bar need. The rest of the user record
     * (lock counter, delete info...) never reaches the browser.
     *
     * @return array{id: int, name: string, username: string, role: string, office: string}|null
     */
    private function authUser(Request $request): ?array
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role->value,
            'office' => $user->office->value,
        ];
    }

    /**
     * Hospital name and subtitle for the top bar and login screen, and the
     * logo addresses. Read from the settings table and the disk at most once
     * a minute (HospitalSettings::shared), not on every page.
     *
     * @return array{name: string, subtitle: string, logo_url: string|null, login_logo_url: string|null}
     */
    private function hospital(Request $request): array
    {
        $shared = app(HospitalSettings::class)->shared();
        $version = $shared['logo_version'];
        $user = $request->user();

        // Login page logo: from the public, logo-only route. Null when no logo is set.
        $public = $version === null ? null : route('hospital.logo.public', ['v' => $version], false);

        return [
            'name' => $shared['name'],
            'subtitle' => $shared['subtitle'],
            // Top bar logo, for every signed-in role: the signed-in route for the roles that may load it
            // (Admin, Viewer), the public logo-only route for the others (Encoder, System Admin).
            'logo_url' => $user === null || $version === null
                ? null
                : (Gate::forUser($user)->allows(Permission::ViewReports->value)
                    ? route('hospital.logo', ['v' => $version], false)
                    : $public),
            'login_logo_url' => $public,
        ];
    }
}
