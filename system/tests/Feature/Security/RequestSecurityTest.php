<?php

use App\Http\Middleware\AnswerOnlyToServerNames;
use App\Http\Middleware\RefuseCrossSiteWrites;
use App\Models\Patient;
use App\Providers\AppServiceProvider;
use App\Services\HttpsCertificates;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\HttpsTestFolders;

require_once __DIR__.'/../../Support/HttpsFakes.php';

/*
 * Step 7h-3: security for the requests the browser sends.
 *
 * 1. The PHP version is never told (no X-Powered-By; Apache: ServerTokens Prod).
 * 2. A save or delete sent from another site is refused (Sec-Fetch-Site, Origin),
 *    on top of the CSRF token.
 * 3. On the server, the system answers only to the names and addresses in its
 *    certificate (and localhost).
 * 4. Every user may send at most SAVES_PER_MINUTE saves and deletes a minute.
 * 5. The patient search answers only the Encode screen's own search (JSON),
 *    for 2 to 121 characters of letters, digits, spaces and . , ' - /, and the
 *    web server's request log never has search text (Apache log without the query).
 */

// --- 1. No PHP version ----------------------------------------------------------

it('never tells the PHP version, even with expose_php on (a real PHP server)', function () {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr((string) stream_socket_get_name($socket, false), strrpos((string) stream_socket_get_name($socket, false), ':') + 1);
    fclose($socket);

    $process = new Process(
        [PHP_BINARY, '-d', 'expose_php=On', '-S', "127.0.0.1:{$port}", base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        public_path(),
        // No database or session writes from this server: it only answers /up.
        ['APP_ENV' => 'testing', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'DB_DATABASE' => 'patient_census_test', 'LOG_CHANNEL' => 'null'],
    );
    $process->start();

    try {
        $headers = false;

        for ($i = 0; $i < 50 && $headers === false; $i++) {
            usleep(100_000);
            $headers = @get_headers("http://127.0.0.1:{$port}/up", true);
        }

        expect($headers)->toBeArray('the PHP server did not answer: '.$process->getErrorOutput());

        $headers = array_change_key_case($headers);

        expect($headers)->not->toHaveKey('x-powered-by')
            // The answer really came through the app (its security headers are there).
            ->and($headers)->toHaveKey('x-content-type-options');
    } finally {
        $process->stop(1);
    }
});

it('makes Apache name itself without a version and log no search text', function () {
    $site = file_get_contents(base_path('scripts/windows/write-vhost.ps1'));

    expect($site)->toContain('ServerTokens Prod')
        ->toContain('ServerSignature Off')
        // %U is the path without the query (?q=, ?s=); %r and %q would log the query.
        ->toContain('LogFormat "%h %l %u %t \"%m %U %H\" %>s %b" census_no_query')
        ->not->toMatch('/LogFormat[^\n]*%(r|q)\b/')
        ->and(substr_count($site, 'CustomLog "logs/census-access.log" census_no_query'))->toBe(2);
});

// --- 2. Saves from another site ----------------------------------------------------

it('refuses a save or delete sent from another site, whatever its token', function (array $headers) {
    $user = userWithRole('encoder');

    $this->actingAs($user)
        ->withHeaders($headers)
        ->post('https://census-server/logout')
        ->assertForbidden()
        ->assertSee(RefuseCrossSiteWrites::MESSAGE);

    // Not signed out: the request did nothing.
    $this->assertAuthenticatedAs($user);
})->with([
    'another site (Sec-Fetch-Site)' => [['Sec-Fetch-Site' => 'cross-site']],
    'a neighbour site (Sec-Fetch-Site)' => [['Sec-Fetch-Site' => 'same-site']],
    'another site (Origin)' => [['Origin' => 'https://example.com']],
    'same name, other scheme (Origin)' => [['Origin' => 'http://census-server']],
    'same name, other port (Origin)' => [['Origin' => 'https://census-server:8443']],
    'no origin (a file or sandbox)' => [['Origin' => 'null']],
    'Sec-Fetch-Site wins over a matching Origin' => [['Sec-Fetch-Site' => 'cross-site', 'Origin' => 'https://census-server']],
]);

it('lets the system\'s own pages save', function (array $headers) {
    $this->actingAs(userWithRole('encoder'))
        ->withHeaders($headers)
        ->post('https://census-server/logout')
        ->assertRedirect();

    $this->assertGuest();
})->with([
    'same site (Sec-Fetch-Site)' => [['Sec-Fetch-Site' => 'same-origin', 'Origin' => 'https://census-server']],
    'same site (Origin only, older browser)' => [['Origin' => 'https://census-server']],
    'typed or bookmarked (Sec-Fetch-Site none)' => [['Sec-Fetch-Site' => 'none']],
    'no header at all (the CSRF token still decides)' => [[]],
]);

it('refuses a log in sent from another site too', function () {
    userWithRole('encoder', ['username' => 'er.cruz']);

    $this->withHeaders(['Sec-Fetch-Site' => 'cross-site'])
        ->post('https://census-server/login', ['username' => 'er.cruz', 'password' => 'password'])
        ->assertForbidden();

    $this->assertGuest();
});

it('lets another site link to a page (reading is not refused)', function () {
    $this->actingAs(userWithRole('admin'))
        ->withHeaders(['Sec-Fetch-Site' => 'cross-site', 'Origin' => 'https://example.com'])
        ->get('https://census-server/reports')
        ->assertOk();
});

// --- 3. Only the server's own names -------------------------------------------------

/** A server certificate for census-server, census-server.hospital.local and 192.168.1.10 in a test folder. */
function rsServerCertificate(object $test): void
{
    $test->httpsBase = storage_path('framework/testing/hosts-'.uniqid());
    HttpsTestFolders::use($test->httpsBase);
    @mkdir($test->httpsBase.'/certs', 0755, true);

    [$caCert, $caKey] = HttpsTestFolders::shortLivedCa(30);
    [$cert] = HttpsTestFolders::serverCertificate($caCert, $caKey, 30, ['census-server', 'census-server.hospital.local', 'localhost'], ['192.168.1.10', '127.0.0.1']);
    file_put_contents($test->httpsBase.'/certs/'.HttpsCertificates::SERVER_CERT, $cert);
}

afterEach(function () {
    if (isset($this->httpsBase)) {
        File::deleteDirectory($this->httpsBase);
    }
});

it('answers on the server at every name and address in its certificate, and at localhost', function (string $host) {
    rsServerCertificate($this);
    $this->app->detectEnvironment(fn () => 'production');

    $this->get("https://{$host}/login")->assertOk();
})->with(['census-server', 'CENSUS-SERVER', 'census-server.hospital.local', '192.168.1.10', 'localhost', '127.0.0.1']);

it('refuses any other name on the server, with a short message and no page', function (string $host) {
    rsServerCertificate($this);
    $this->app->detectEnvironment(fn () => 'production');

    $response = $this->get("https://{$host}/login");

    expect($response->getStatusCode())->toBe(421)
        ->and($response->getContent())->toBe(AnswerOnlyToServerNames::MESSAGE)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with(['evil.example', 'census-server.evil.example', '192.168.1.99', 'census']);

it('does not limit the names without a certificate, on a development PC or in tests', function (string $case) {
    if ($case === 'production, no certificate') {
        $this->httpsBase = storage_path('framework/testing/hosts-'.uniqid());
        HttpsTestFolders::use($this->httpsBase);
        $this->app->detectEnvironment(fn () => 'production');
    } else {
        rsServerCertificate($this);
        $this->app->detectEnvironment(fn () => $case);
    }

    $this->get('https://any-name.example/login')->assertOk();
})->with(['production, no certificate', 'local', 'testing']);

it('does not lock anyone out when the certificate file is damaged (System health shows it)', function () {
    rsServerCertificate($this);
    file_put_contents($this->httpsBase.'/certs/'.HttpsCertificates::SERVER_CERT, 'not a certificate');
    $this->app->detectEnvironment(fn () => 'production');

    $this->get('https://any-name.example/login')->assertOk();
});

// --- 4. Saves per user per minute ---------------------------------------------------

it('lets each user send at most SAVES_PER_MINUTE saves and deletes a minute, then asks them to wait', function () {
    $encoder = userWithRole('encoder');
    $limit = AppServiceProviderLimits::savesPerMinute();

    // An empty visit form is refused by its own rules: it still counts as a save.
    for ($i = 0; $i < $limit; $i++) {
        $this->actingAs($encoder)->from('/encode')->post('/visits', [])->assertRedirect('/encode');
    }

    $this->actingAs($encoder)->from('/encode')->post('/visits', [])
        ->assertRedirect('/encode')
        ->assertSessionHas('inertia.flash_data.toast.message', 'Too many saves in one minute. Wait a moment and try again.');

    // The next minute it works again.
    $this->travel(61)->seconds();
    $this->actingAs($encoder)->from('/encode')->post('/visits', [])->assertSessionHasErrors('last_name');
});

it('counts each user apart, and never counts pages that are only read', function () {
    $first = userWithRole('encoder');
    $second = userWithRole('admin');
    $limit = AppServiceProviderLimits::savesPerMinute();

    for ($i = 0; $i < $limit; $i++) {
        $this->actingAs($first)->from('/encode')->post('/visits', []);
    }

    // Reading is not limited by this rule.
    for ($i = 0; $i < $limit + 5; $i++) {
        $this->actingAs($first)->get('/encode')->assertOk();
    }

    // Another user still saves.
    $this->actingAs($second)->from('/encode')->post('/visits', [])->assertSessionHasErrors('last_name');
});

it('answers a JSON save over the limit with 429 and the same message', function () {
    $encoder = userWithRole('encoder');

    for ($i = 0; $i < AppServiceProviderLimits::savesPerMinute(); $i++) {
        $this->actingAs($encoder)->postJson('/visits', []);
    }

    $this->actingAs($encoder)->postJson('/visits', [])
        ->assertStatus(429)
        ->assertJson(['message' => 'Too many saves in one minute. Wait a moment and try again.'])
        ->assertHeader('Retry-After');
});

// --- 5. The patient search ------------------------------------------------------------

it('answers the patient search only to the Encode screen\'s own search (JSON), not to an address typed in the browser', function () {
    $this->actingAs(userWithRole('encoder'))->get('/patients/search?q=cruz')->assertNotFound();
    $this->actingAs(userWithRole('encoder'))->getJson('/patients/search?q=cruz')->assertOk()->assertJsonStructure(['query', 'data']);
});

it('searches names, Patient IDs and serial numbers as before', function (string $q) {
    $this->actingAs(userWithRole('encoder'))->getJson('/patients/search?q='.urlencode($q))
        ->assertOk()
        ->assertJson(['query' => $q]);
})->with(['Dela Cruz', "O'Neil", 'Ma. Luisa', 'Santos-Reyes', 'Santos, Maria', 'Peña', 'P-000012', 'O-12345', '1/2-PA']);

it('gives no result for search text that is too long or has other characters', function (string $q) {
    $this->actingAs(userWithRole('encoder'))->getJson('/patients/search?q='.urlencode($q))
        ->assertOk()
        ->assertJson(['data' => []]);
})->with([
    'too long' => str_repeat('a', 122),
    'a tag' => '<script>',
    'a semicolon' => 'santos;',
    'a percent sign' => 'san%',
    'an underscore' => 'san_',
    'a line break' => "santos\nreyes",
]);

it('still finds a long name of 60 + 1 + 60 characters (the duplicate check sends last and first name)', function () {
    $last = str_repeat('a', 60);
    $first = str_repeat('b', 60);
    Patient::factory()->create(['last_name' => $last, 'first_name' => $first]);

    $this->actingAs(userWithRole('encoder'))->getJson('/patients/search?q='.urlencode("{$last} {$first}"))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

/** The limit, read from the provider so the tests follow it. */
final class AppServiceProviderLimits
{
    public static function savesPerMinute(): int
    {
        return AppServiceProvider::SAVES_PER_MINUTE;
    }
}
