<?php

use App\Actions\Fortify\AuthenticateUser;
use App\Http\Middleware\EndSessionAtDailyCutoff;
use App\Http\Middleware\EndSessionWhenAccessRemoved;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
use Symfony\Component\Process\Process;

/*
 * Step 7h-2: the browser's Back button after Log out (shared office PCs).
 *
 * Inertia keeps each page's data (patient names, diagnoses, reports) in the
 * browser history of the tab. Without protection, the next person at the PC
 * presses Back after Log out and sees those pages again, without asking the
 * server.
 *
 * - Every page is stored in the history encrypted ("encryptHistory"), with a
 *   key kept in that browser tab only. Only where the browser can encrypt:
 *   HTTPS, or http://localhost / 127.0.0.1 on the developer PC.
 * - Log out, the 8:00 PM sign-out and removed access (deactivated, locked, in
 *   Trash) drop that key ("clearHistory"); so does the Log in page itself,
 *   whatever ended the session. An earlier page can then no longer be read:
 *   Inertia asks the server for it, and the server answers a signed-out
 *   browser with the Log in page.
 * - "Cache-Control: no-store" on every page and data answer: the browser
 *   keeps no copy on disk or in its back/forward cache.
 */

/** Headers of the request Inertia sends when it loads a page by itself (a click, or Back it cannot decrypt). */
function hpInertiaHeaders(): array
{
    // The version of the built files, as the browser has it, so the server does not answer 409 ("reload").
    $version = (string) app(HandleInertiaRequests::class)->version(Request::create('/'));

    return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => $version];
}

/** The Inertia page object of a response, from the page's HTML or the Inertia JSON. @return array<string, mixed> */
function hpPage(TestResponse $response): array
{
    // An Inertia JSON answer (X-Inertia) is the page object itself; an HTML page carries it in the view.
    return $response->headers->get('X-Inertia') === 'true' ? $response->json() : $response->inertiaPage();
}

function hpAt(string $time): Carbon
{
    return Carbon::parse($time, 'Asia/Manila');
}

function hpSignedInBySession(User $user)
{
    return test()->withSession([Auth::guard('web')->getName() => $user->id]);
}

// --- Encrypted history -------------------------------------------------------

it('stores a signed-in page encrypted in the browser history over HTTPS', function (array $headers) {
    $this->actingAs(userWithRole('encoder'));

    $response = $this->get('https://census-server/encode', $headers)->assertOk();

    expect(hpPage($response))->toHaveKey('encryptHistory', true)
        ->and(hpPage($response))->not->toHaveKey('clearHistory');
})->with([
    'first page load (HTML)' => [[]],
    'page loaded by Inertia (JSON)' => fn () => hpInertiaHeaders(),
]);

it('encrypts every role\'s pages', function (string $role, string $path) {
    $this->actingAs(userWithRole($role));

    expect(hpPage($this->get("https://census-server{$path}")->assertOk()))->toHaveKey('encryptHistory', true);
})->with([
    'Encoder: Encode' => ['encoder', '/encode'],
    'Admin: Records' => ['admin', '/records/visits'],
    'Admin: Reports' => ['admin', '/reports'],
    'Viewer: Reports' => ['viewer', '/reports'],
    'System Admin: User accounts' => ['system_admin', '/users'],
]);

it('encrypts the history wherever the browser can encrypt (HTTPS, or this PC by localhost / 127.0.0.1)', function (string $url) {
    $this->actingAs(userWithRole('encoder'));

    expect(hpPage($this->get($url)->assertOk()))->toHaveKey('encryptHistory', true);
})->with([
    'https, server name' => 'https://census-server/encode',
    'https, IP address' => 'https://192.168.1.10/encode',
    'http://localhost (developer PC)' => 'http://localhost:8000/encode',
    'http://127.0.0.1 (developer PC)' => 'http://127.0.0.1:8000/encode',
    'http://[::1]' => 'http://[::1]:8000/encode',
    'http://*.localhost' => 'http://census.localhost/encode',
]);

it('does not ask for encryption on plain http to another PC, where the browser cannot encrypt', function (string $url) {
    // Inertia's browser code needs window.crypto.subtle, which the browser only
    // gives on https or localhost. Asked to encrypt without it, Inertia stops
    // updating the address bar and history, so the page would break. Since
    // Step 7h the server answers port 80 only with a redirect to https.
    $this->actingAs(userWithRole('encoder'));

    expect(hpPage($this->get($url)->assertOk()))->not->toHaveKey('encryptHistory');
})->with([
    'http, server name' => 'http://census-server/encode',
    'http, IP address' => 'http://192.168.1.10/encode',
    'http, a name that only starts with 127' => 'http://127.example/encode',
]);

it('knows which addresses the browser treats as secure', function (string $url, bool $secure) {
    expect(HandleInertiaRequests::browserCanEncryptHistory(Request::create($url)))->toBe($secure);
})->with([
    ['https://census-server/', true],
    ['https://10.0.0.5:8443/', true],
    ['http://localhost/', true],
    ['http://LOCALHOST:8000/', true],
    ['http://127.0.0.1/', true],
    ['http://127.10.20.30:8000/', true],
    ['http://[::1]/', true],
    ['http://census.localhost/', true],
    ['http://census-server/', false],
    ['http://192.168.1.10/', false],
    ['http://localhost.example/', false],
    ['http://127.0.0.1.example/', false],
    ['http://notlocalhost/', false],
]);

// --- History cleared when the session ends ------------------------------------

it('clears the history on Log out, and Back then shows the Log in page', function () {
    $user = userWithRole('encoder');
    $this->actingAs($user);
    $this->get('https://census-server/encode')->assertOk();

    // Log out: the next page the browser gets tells it to drop the key.
    $this->post('https://census-server/logout')
        ->assertRedirect()
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
    $this->assertGuest();

    // Fortify sends the browser to "/", which sends a guest to Log in.
    $login = $this->followingRedirects()->get('https://census-server/', hpInertiaHeaders());
    expect(hpPage($login))->toHaveKey('component', 'auth/login')
        ->toHaveKey('clearHistory', true)
        ->toHaveKey('encryptHistory', true);

    // Back: the earlier page can no longer be decrypted, so Inertia asks the
    // server for it. A signed-out browser gets the Log in page, never the page.
    $back = $this->followingRedirects()->get('https://census-server/encode', hpInertiaHeaders());
    expect(hpPage($back))->toHaveKey('component', 'auth/login');
});

it('clears the history at the 8:00 PM sign-out', function () {
    $user = userWithRole('encoder');
    $this->travelTo(hpAt('2026-12-21 20:05'));

    $this->actingAs($user)
        ->withSession([EndSessionAtDailyCutoff::SESSION_KEY => hpAt('2026-12-21 07:30')->getTimestamp()])
        ->get('https://census-server/encode', hpInertiaHeaders())
        ->assertRedirect(route('login'))
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true)
        ->assertSessionHas('status', 'Your session ended at 8:00 PM. Please log in again.');

    $this->assertGuest();

    $login = $this->get('https://census-server/login', hpInertiaHeaders());
    expect(hpPage($login))->toHaveKey('component', 'auth/login')->toHaveKey('clearHistory', true)
        ->and(hpPage($login)['props']['status'])->toBe('Your session ended at 8:00 PM. Please log in again.');
});

it('clears the history at the 8:00 PM sign-out of a JSON request (patient search) too', function () {
    $this->travelTo(hpAt('2026-12-21 21:00'));

    $this->actingAs(userWithRole('encoder'))
        ->withSession([EndSessionAtDailyCutoff::SESSION_KEY => hpAt('2026-12-21 08:00')->getTimestamp()])
        ->getJson('https://census-server/patients/search?q=cruz')
        ->assertUnauthorized()
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
});

it('clears the history when access is removed while signed in', function (string $how, string $message) {
    $user = userWithRole('encoder');

    match ($how) {
        'deactivated' => DB::table('users')->where('id', $user->id)->update(['is_active' => false]),
        'locked' => DB::table('users')->where('id', $user->id)->update(['failed_attempts' => 5, 'locked_at' => now()]),
        'trashed' => $user->moveToTrash(userWithRole('admin'), 'Left the hospital'),
    };

    hpSignedInBySession($user)->get('https://census-server/encode', hpInertiaHeaders())
        ->assertRedirect(route('login'))
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true)
        ->assertSessionHasErrors(['username' => $message]);

    $this->assertGuest();
})->with([
    'deactivated' => ['deactivated', AuthenticateUser::DEACTIVATED_MESSAGE],
    'locked' => ['locked', fn () => AuthenticateUser::lockedMessage()],
    'moved to Trash' => ['trashed', EndSessionWhenAccessRemoved::REMOVED_MESSAGE],
]);

it('clears the history when access is removed during a JSON request (patient search) too', function () {
    $user = userWithRole('encoder');
    DB::table('users')->where('id', $user->id)->update(['is_active' => false]);

    hpSignedInBySession($user)->getJson('https://census-server/patients/search?q=cruz')
        ->assertUnauthorized()
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
});

it('clears the history on every Log in page, whatever ended the session', function () {
    // E.g. the session was ended by a password reset (UserSessions) or emptied
    // by a restore: the browser arrives at Log in with no Log out before it.
    $page = hpPage($this->get('https://census-server/login')->assertOk());

    expect($page)->toHaveKey('component', 'auth/login')->toHaveKey('clearHistory', true);
});

it('clears the history only once, not on the pages after the Log in page', function () {
    expect(hpPage($this->get('https://census-server/login')))->toHaveKey('clearHistory', true);

    $this->actingAs(userWithRole('encoder'));

    expect(hpPage($this->get('https://census-server/encode')->assertOk()))->not->toHaveKey('clearHistory');
});

it('does not clear the history on an ordinary page', function () {
    $this->actingAs(userWithRole('admin'));

    expect(hpPage($this->get('https://census-server/reports')->assertOk()))->not->toHaveKey('clearHistory');
});

it('puts /login in the address bar when Back ends on the Log in page (browser code, vitest)', function () {
    // After Log out, Back loads an earlier address and the server answers with
    // the Log in page. When that page equals the one on screen, Inertia leaves
    // the earlier address in the address bar; app.tsx then puts /login there
    // (resources/js/lib/login-address.ts, tested in login-address.test.ts).
    $vitest = base_path('node_modules/.bin/'.(PHP_OS_FAMILY === 'Windows' ? 'vitest.cmd' : 'vitest'));

    if (! is_file($vitest)) {
        $this->markTestSkipped('node_modules is not installed here (run npm install).');
    }

    $process = new Process([$vitest, 'run', '--config', 'vitest.config.ts', 'resources/js/lib/login-address.test.ts'], base_path());
    $process->setTimeout(180);
    $process->run();

    expect($process->getOutput().$process->getErrorOutput())->toContain('5 passed')
        ->and($process->getExitCode())->toBe(0)
        ->and(file_get_contents(resource_path('js/app.tsx')))
        ->toContain("router.on('success', (event) => showLoginAddress(event.detail.page))")
        ->toContain("router.on('error', (event) => showLoginAddress(event.detail.page))");
});

// --- No copy in the browser cache ---------------------------------------------

it('tells the browser not to keep any copy of a page or data answer', function (string $case) {
    $user = userWithRole('encoder');

    $response = match ($case) {
        'Log in page' => $this->get('https://census-server/login'),
        'signed-in page (HTML)' => $this->actingAs($user)->get('https://census-server/encode'),
        'signed-in page (Inertia JSON)' => $this->actingAs($user)->get('https://census-server/encode', hpInertiaHeaders()),
        'patient search (JSON)' => $this->actingAs($user)->getJson('https://census-server/patients/search?q=cruz'),
        'redirect to Log in' => $this->get('https://census-server/encode'),
        'error page' => $this->actingAs($user)->get('https://census-server/users'),
        'after Log out' => $this->actingAs($user)->post('https://census-server/logout'),
    };

    $cacheControl = (string) $response->headers->get('Cache-Control');

    expect($cacheControl)->toContain('no-store')->toContain('private')
        ->not->toContain('public')->not->toContain('max-age');
})->with([
    'Log in page', 'signed-in page (HTML)', 'signed-in page (Inertia JSON)', 'patient search (JSON)',
    'redirect to Log in', 'error page', 'after Log out',
]);

it('keeps the caching a response chose for itself (the hospital logo)', function () {
    Route::middleware('web')->get('/__hp-cached', fn () => response('logo')->header('Cache-Control', 'public, max-age=86400'));
    Route::middleware('web')->get('/__hp-private-cached', fn () => response('logo')->header('Cache-Control', 'private, max-age=86400'));
    Route::middleware('web')->get('/__hp-plain', fn () => response('page'));

    expect($this->get('/__hp-cached')->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=86400')->not->toContain('no-store')
        ->and($this->get('/__hp-private-cached')->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=86400')->not->toContain('no-store')
        ->and($this->get('/__hp-plain')->headers->get('Cache-Control'))->toContain('no-store');
});
