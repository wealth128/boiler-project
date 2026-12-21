<?php

use App\Services\AdminAlerts;
use App\Services\BackupMonitor;
use App\Services\HealthChecker;
use App\Services\HttpsCertificates;
use App\Services\SchedulerHeartbeat;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeHttpsCertificates;
use Tests\Support\HttpsTestFolders;

require_once __DIR__.'/../../Support/HttpsFakes.php';

/*
 * Step 7h: the System health line "HTTPS certificate" (OK, Warning 60 days
 * before the end, Problem when it ended or the name / address no longer
 * matches) and the Admin bar from 30 days before. The certificates are real
 * test certificates made with PHP's openssl; the date is moved with travelTo.
 */

beforeEach(function () {
    $this->base = storage_path('framework/testing/https-health-'.uniqid());
    HttpsTestFolders::use($this->base);
    $this->certs = $this->base.'/certs';

    $this->pc = new FakeHttpsCertificates;
    app()->instance(HttpsCertificates::class, $this->pc);
    userWithRole('admin');

    config(['app.url' => 'https://census-server', 'session.secure' => true]);
});

afterEach(function () {
    File::deleteDirectory($this->base);
});

/** Make the certificates as install.bat does. */
function httpsInstalled(): void
{
    expect(Artisan::call('census:certificate'))->toBe(0);
}

/** @return array{status: string, detail: string, todo: string} */
function httpsHealth(): array
{
    return app(HttpsCertificates::class)->health();
}

it('is OK while the certificate is good and has this server\'s name and address', function () {
    httpsInstalled();
    $ends = $this->pc->inspect()['valid_to']->format('d-M-Y');

    expect(httpsHealth())->toBe([
        'status' => HealthChecker::OK,
        'detail' => "Valid until {$ends}, for census-server, localhost, 127.0.0.1, 192.168.1.10.",
        'todo' => 'Nothing to do.',
    ]);
});

it('is a Warning from 60 days before the end, and OK the day before that', function () {
    httpsInstalled();
    $ends = $this->pc->inspect()['valid_to'];

    $this->travelTo($ends->subDays(62));
    expect(httpsHealth()['status'])->toBe(HealthChecker::OK);

    $this->travelTo($ends->subDays(60));
    $result = httpsHealth();

    expect($result['status'])->toBe(HealthChecker::WARNING)
        ->and($result['detail'])->toBe('The server certificate ends on '.$ends->format('d-M-Y').', in 60 days.')
        ->and($result['todo'])->toBe('Tell IT: run renew-cert.bat on the server before then. The office PCs need nothing.');
});

it('is a Problem once the certificate has expired', function () {
    httpsInstalled();
    $ends = $this->pc->inspect()['valid_to'];

    $this->travelTo($ends->addMinute());
    $result = httpsHealth();

    expect($result['status'])->toBe(HealthChecker::PROBLEM)
        ->and($result['detail'])->toBe('The server certificate expired on '.$ends->format('d-M-Y').'. Browsers show a warning instead of the Log in page.')
        ->and($result['todo'])->toBe('Tell IT: run renew-cert.bat on the server. The office PCs need nothing.');
});

it('is a Problem when the server was renamed, and OK again after renew-cert', function () {
    httpsInstalled();
    $this->pc->host = 'NEW-SERVER';

    $result = httpsHealth();

    expect($result['status'])->toBe(HealthChecker::PROBLEM)
        ->and($result['detail'])->toBe('This server is now called new-server, but the certificate is for census-server, localhost. Browsers show a warning.');

    Artisan::call('census:certificate', ['--renew' => true]);

    expect(httpsHealth()['status'])->toBe(HealthChecker::OK);
});

it('is a Problem when none of this server\'s addresses is in the certificate, a Warning when one of two is missing', function () {
    httpsInstalled();

    $this->pc->ips = ['10.1.1.1'];
    expect(httpsHealth()['status'])->toBe(HealthChecker::PROBLEM)
        ->and(httpsHealth()['detail'])->toContain("does not have this server's address (10.1.1.1)");

    $this->pc->ips = ['192.168.1.10', '10.1.1.1'];
    expect(httpsHealth())->toMatchArray([
        'status' => HealthChecker::WARNING,
        'detail' => 'The address 10.1.1.1 is not in the certificate. A browser that opens https://10.1.1.1/ shows a warning.',
    ]);
});

it('is a Problem when the certificate was not made by the hospital certificate authority', function () {
    httpsInstalled();
    [$caCert, $caKey] = HttpsTestFolders::shortLivedCa(3000, 'Someone else');
    [$cert, $key] = HttpsTestFolders::serverCertificate($caCert, $caKey, 800, ['census-server', 'localhost'], ['127.0.0.1', '192.168.1.10']);
    file_put_contents($this->certs.'/server.crt', $cert);
    file_put_contents($this->certs.'/server.key', $key);

    expect(httpsHealth()['status'])->toBe(HealthChecker::PROBLEM)
        ->and(httpsHealth()['detail'])->toContain('not made by the hospital certificate authority');
});

it('is a Problem when the certificate file is damaged', function () {
    httpsInstalled();
    file_put_contents($this->certs.'/server.crt', 'not a certificate');

    expect(httpsHealth())->toMatchArray(['status' => HealthChecker::PROBLEM, 'detail' => 'The server certificate cannot be read.']);
});

it('without a certificate: a Warning on plain http, a Problem when HTTPS is switched on', function () {
    config(['app.url' => 'http://census-server', 'session.secure' => false]);

    expect(httpsHealth())->toMatchArray(['status' => HealthChecker::WARNING])
        ->and(httpsHealth()['detail'])->toStartWith('HTTPS is not set up.');

    config(['app.url' => 'https://census-server', 'session.secure' => true]);

    expect(httpsHealth())->toMatchArray([
        'status' => HealthChecker::PROBLEM,
        'detail' => 'HTTPS is switched on, but the server certificate file is missing.',
    ]);
});

it('is a Warning when the certificate is good but the login cookie may still travel over http', function () {
    httpsInstalled();
    config(['session.secure' => false]);

    expect(httpsHealth())->toMatchArray(['status' => HealthChecker::WARNING])
        ->and(httpsHealth()['detail'])->toContain('SESSION_SECURE_COOKIE is off');
});

it('is one of the System health checks, labelled "HTTPS certificate"', function () {
    httpsInstalled();

    // The real checker, without the MySQL root login and mysql program checks.
    $checker = new class(app(BackupMonitor::class), app(SchedulerHeartbeat::class)) extends HealthChecker
    {
        protected function rootHasNoPassword(): bool
        {
            return false;
        }

        protected function mysqlClientWorks(): bool
        {
            return true;
        }
    };

    $row = collect($checker->checks())->firstWhere('key', 'https');

    expect($row['label'])->toBe('HTTPS certificate')
        ->and($row['status'])->toBe(HealthChecker::OK);
});

// --- The Admin bar --------------------------------------------------------------

it('shows no bar until 30 days before the end, a yellow one from then, a red one once it ended', function () {
    httpsInstalled();
    $ends = $this->pc->inspect()['valid_to'];
    $date = $ends->format('d-M-Y');

    $this->travelTo($ends->subDays(32));
    expect($this->pc->alert())->toBeNull();

    $this->travelTo($ends->subDays(30));
    expect($this->pc->alert())->toBe([
        'level' => 'warning',
        'message' => "The HTTPS certificate ends on {$date} (in 30 days). Tell IT to run renew-cert.bat on the server.",
        'link' => 'health',
    ]);

    $this->travelTo($ends->addHour());
    expect($this->pc->alert())->toBe([
        'level' => 'error',
        'message' => "The HTTPS certificate expired on {$date}. Browsers show a warning. Tell IT to run renew-cert.bat on the server.",
        'link' => 'health',
    ]);
});

it('shows the bar on every Admin page, linking to System health, and never to other roles', function () {
    httpsInstalled();
    $this->travelTo($this->pc->inspect()['valid_to']->subDays(10));
    AdminAlerts::forget();

    $this->actingAs(userWithRole('admin'))->get('/records/visits')
        ->assertInertia(fn (Assert $page) => $page->where('backupAlerts', fn ($alerts) => collect($alerts)->contains(
            fn ($alert) => ($alert['link'] ?? null) === 'health' && str_starts_with($alert['message'], 'The HTTPS certificate ends on'),
        ))->etc());

    $this->actingAs(userWithRole('encoder'))->get('/encode')
        ->assertInertia(fn (Assert $page) => $page->where('backupAlerts', [])->etc());
});

it('shows no bar when there is no certificate at all (a development PC)', function () {
    expect($this->pc->alert())->toBeNull();
});
