<?php

use App\Models\User;
use App\Services\HospitalSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/*
 * Step 7h: the system over https://. Apache serves it directly (no proxy in
 * between), so Laravel sees the request as secure and builds every address
 * and redirect with https from the request itself. With
 * SESSION_SECURE_COOKIE=true the login cookies only travel over HTTPS.
 */

beforeEach(function () {
    config(['app.url' => 'https://census-server', 'session.secure' => true]);
});

it('keeps https in every redirect: a signed-out visitor goes to the https:// Log in page', function () {
    $this->get('https://census-server/')->assertRedirect('https://census-server/login');
    $this->get('https://census-server/records/visits')->assertRedirect('https://census-server/login');
});

it('keeps https after logging in, on the landing page of each role', function () {
    User::factory()->create(['username' => 'er.cruz']);

    $response = $this->from('https://census-server/login')->post('https://census-server/login', [
        'username' => 'er.cruz',
        'password' => 'password',
    ]);

    expect($response->headers->get('Location'))->toBe('https://census-server/encode');
});

it('builds https addresses for the same server, whatever name or IP the browser used', function (string $host) {
    $this->get("https://{$host}/")->assertRedirect("https://{$host}/login");
})->with(['census-server', '192.168.1.10', 'census-server.hospital.local']);

it('marks the login cookie and the XSRF cookie Secure, HttpOnly for the login cookie, SameSite Lax', function () {
    $response = $this->get('https://census-server/login')->assertOk();
    $cookies = collect($response->headers->getCookies())->keyBy(fn ($c) => $c->getName());

    $session = $cookies[config('session.cookie')];
    $xsrf = $cookies['XSRF-TOKEN'];

    expect($session->isSecure())->toBeTrue()
        ->and($session->isHttpOnly())->toBeTrue()
        ->and(strtolower((string) $session->getSameSite()))->toBe('lax')
        ->and($xsrf->isSecure())->toBeTrue();
});

it('sends Strict-Transport-Security over HTTPS for one year, this server only, no preload', function () {
    $header = $this->get('https://census-server/login')->headers->get('Strict-Transport-Security');

    expect($header)->toBe('max-age=31536000')
        ->and($header)->not->toContain('includeSubDomains')
        ->and($header)->not->toContain('preload')
        ->and($this->get('http://census-server/login')->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('serves the public logo over https', function () {
    Storage::fake('local');
    app(HospitalSettings::class)->storeImage('logo', UploadedFile::fake()->image('logo.png', 200, 80));

    $response = $this->get('https://census-server/hospital-logo')->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000');
});

it('sends the PDF and Excel files and the print view over https', function () {
    $this->travelTo(Carbon::parse('2026-10-15 10:00', 'Asia/Manila'));
    $admin = userWithRole('admin');
    $query = 'type=monthly&month=2026-09';

    $pdf = $this->actingAs($admin)->get("https://census-server/reports/export/pdf?{$query}")->assertOk();
    $excel = $this->actingAs($admin)->get("https://census-server/reports/export/excel?{$query}")->assertOk();
    $print = $this->actingAs($admin)->get("https://census-server/reports/print?{$query}")->assertOk();

    expect($pdf->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($excel->headers->get('Content-Disposition'))->toContain('.xlsx')
        ->and($print->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000')
        // Nothing on the print page points back to plain http.
        ->and($print->getContent())->not->toContain('http://census-server');
});
