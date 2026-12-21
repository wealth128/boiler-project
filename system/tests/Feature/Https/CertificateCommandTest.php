<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AdminAlerts;
use App\Services\AuditLogger;
use App\Services\HttpsCertificates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\Support\FakeHttpsCertificates;
use Tests\Support\HttpsTestFolders;

require_once __DIR__.'/../../Support/HttpsFakes.php';

/*
 * php artisan census:certificate (Step 7h). The certificates are made for real
 * with PHP's openssl in a test folder; only the PC (name, addresses) and the
 * folder rights (icacls) are stood in for.
 */

beforeEach(function () {
    $this->base = storage_path('framework/testing/https-'.uniqid());
    HttpsTestFolders::use($this->base);
    $this->certs = $this->base.'/certs';
    $this->backupCa = $this->base.'/backups/'.HttpsCertificates::BACKUP_FOLDER;
    $this->office = $this->base.'/for-office-pcs';

    $this->pc = new FakeHttpsCertificates;
    app()->instance(HttpsCertificates::class, $this->pc);

    // The audit entry points at the Admin account, as for the other census:* commands.
    $this->admin = userWithRole('admin');
});

afterEach(function () {
    File::deleteDirectory($this->base);
});

/** Run the command and return its output. */
function certificateRun(array $options = []): string
{
    expect(Artisan::call('census:certificate', $options))->toBe(0);

    return Artisan::output();
}

/** @return array<string, mixed> */
function certificateParse(string $path): array
{
    return openssl_x509_parse((string) file_get_contents($path));
}

it('makes the hospital certificate authority for 10 years and a server certificate for 825 days', function () {
    certificateRun();

    $ca = certificateParse($this->certs.'/census-ca.crt');
    $server = certificateParse($this->certs.'/server.crt');

    // The authority: a CA that can only sign certificates, 10 years.
    expect($ca['subject']['CN'])->toBe(HttpsCertificates::CA_NAME)
        ->and($ca['extensions']['basicConstraints'])->toContain('CA:TRUE')
        ->and($ca['extensions']['keyUsage'])->toContain('Certificate Sign')
        ->and(abs($ca['validTo_time_t'] - now()->addDays(3650)->timestamp))->toBeLessThan(86400)
        ->and(openssl_pkey_get_details(openssl_pkey_get_private(file_get_contents($this->certs.'/census-ca.key')))['bits'])->toBe(3072);

    // The server certificate: signed by it, for a web server only, 825 days, SHA-256, 2048-bit key.
    expect($server['extensions']['basicConstraints'])->toContain('CA:FALSE')
        ->and($server['extensions']['extendedKeyUsage'])->toBe('TLS Web Server Authentication')
        ->and($server['issuer']['CN'])->toBe(HttpsCertificates::CA_NAME)
        ->and($server['signatureTypeSN'])->toBe('RSA-SHA256')
        ->and(abs($server['validTo_time_t'] - now()->addDays(825)->timestamp))->toBeLessThan(86400)
        ->and(openssl_x509_verify(file_get_contents($this->certs.'/server.crt'), file_get_contents($this->certs.'/census-ca.crt')))->toBe(1)
        ->and(openssl_x509_check_private_key(file_get_contents($this->certs.'/server.crt'), file_get_contents($this->certs.'/server.key')))->toBeTrue()
        ->and(openssl_pkey_get_details(openssl_pkey_get_private(file_get_contents($this->certs.'/server.key')))['bits'])->toBe(2048);
});

it('puts the computer name, localhost, 127.0.0.1 and the server addresses in the server certificate', function () {
    $this->pc->ips = ['192.168.1.10', '10.0.0.5'];

    $output = certificateRun();
    $info = $this->pc->inspect();

    expect($info['names'])->toBe(['census-server', 'localhost'])
        ->and($info['addresses'])->toBe(['127.0.0.1', '192.168.1.10', '10.0.0.5'])
        ->and($info['from_ca'])->toBeTrue()
        ->and($output)->toContain('A new server certificate was made (there is none yet)')
        ->and($output)->toContain('census-server, localhost, 127.0.0.1, 192.168.1.10, 10.0.0.5');
});

it('adds the full network name and the extra names from .env, and skips a name that is not valid', function () {
    $this->pc->full = 'census-server.hospital.local';
    config(['census.https.extra_names' => 'census, Records-Server , bad_name,']);

    certificateRun();

    expect($this->pc->inspect()['names'])->toBe(['census-server', 'census-server.hospital.local', 'census', 'records-server', 'localhost']);
});

it('keeps a good server certificate when run again, and makes a new one from the same authority with --renew', function () {
    certificateRun();
    $ca = HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt');
    $first = HttpsTestFolders::fingerprint($this->certs.'/server.crt');

    $again = certificateRun();

    expect(HttpsTestFolders::fingerprint($this->certs.'/server.crt'))->toBe($first)
        ->and($again)->toContain('The server certificate is still good until')
        ->and($again)->toContain('The hospital certificate authority is already on this server');

    $renewed = certificateRun(['--renew' => true]);

    // A new server certificate, the same authority: the office PCs need nothing.
    expect(HttpsTestFolders::fingerprint($this->certs.'/server.crt'))->not->toBe($first)
        ->and(HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt'))->toBe($ca)
        ->and($this->pc->inspect()['from_ca'])->toBeTrue()
        ->and($renewed)->toContain('A new server certificate was made (you asked for a new one)');
});

it('makes a new server certificate by itself after a new computer name or address', function (Closure $change, string $why, string $expected) {
    certificateRun();
    $first = HttpsTestFolders::fingerprint($this->certs.'/server.crt');

    $change($this->pc);
    $output = certificateRun();
    $info = $this->pc->inspect();

    expect(HttpsTestFolders::fingerprint($this->certs.'/server.crt'))->not->toBe($first)
        ->and($output)->toContain($why)
        ->and([...$info['names'], ...$info['addresses']])->toContain($expected);
})->with([
    'new computer name' => [fn ($pc) => $pc->host = 'NEW-SERVER', 'the name new-server is not in the one there', 'new-server'],
    'new IP address' => [fn ($pc) => $pc->ips = ['192.168.1.20'], 'the address 192.168.1.20 is not in the one there', '192.168.1.20'],
]);

it('makes a new server certificate by itself from 60 days before the old one ends', function () {
    certificateRun();
    $first = HttpsTestFolders::fingerprint($this->certs.'/server.crt');
    $ends = $this->pc->inspect()['valid_to'];

    $this->travelTo($ends->subDays(61));
    certificateRun();
    expect(HttpsTestFolders::fingerprint($this->certs.'/server.crt'))->toBe($first);

    $this->travelTo($ends->subDays(60));
    $output = certificateRun();

    expect(HttpsTestFolders::fingerprint($this->certs.'/server.crt'))->not->toBe($first)
        ->and($output)->toContain('the one there ends on '.$ends->format('d-M-Y'));
});

it('copies the authority into the backup folder once, and a new server takes it from there', function () {
    $output = certificateRun();
    $ca = HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt');

    expect($output)->toContain('A hospital certificate authority was made')
        ->and($output)->toContain('A copy of the hospital certificate authority is in the backup folder')
        ->and(file_get_contents($this->backupCa.'/census-ca.crt'))->toBe(file_get_contents($this->certs.'/census-ca.crt'))
        ->and(file_get_contents($this->backupCa.'/census-ca.key'))->toBe(file_get_contents($this->certs.'/census-ca.key'))
        ->and(certificateRun())->toContain('The backup folder already has the copy');

    // A new server: nothing in its certificate folder, the same backup folder.
    File::deleteDirectory($this->certs);
    $this->pc->host = 'NEW-SERVER';
    $output = certificateRun();

    expect($output)->toContain('was taken from the backup folder. Office PCs that trusted it before need nothing.')
        ->and(HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt'))->toBe($ca)
        ->and($this->pc->inspect()['from_ca'])->toBeTrue()
        ->and($this->pc->inspect()['names'])->toContain('new-server');
});

it('leaves a different working authority in the backup folder alone and says so', function () {
    certificateRun();
    $theirs = file_get_contents($this->backupCa.'/census-ca.crt');

    // This server gets an authority of its own (made while another, empty backup folder was set).
    File::deleteDirectory($this->certs);
    config(['census.backup.path' => $this->base.'/other-backups']);
    File::ensureDirectoryExists($this->base.'/other-backups');
    certificateRun();

    config(['census.backup.path' => $this->base.'/backups']);
    $output = certificateRun();

    expect($output)->toContain('The backup folder holds a DIFFERENT certificate authority')
        ->and(file_get_contents($this->backupCa.'/census-ca.crt'))->toBe($theirs)
        ->and(HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt'))->not->toBe(HttpsTestFolders::fingerprint($this->backupCa.'/census-ca.crt'));
});

it('replaces a damaged copy in the backup folder with a working one', function () {
    certificateRun();
    file_put_contents($this->backupCa.'/census-ca.key', 'damaged');

    expect(certificateRun())->toContain('A copy of the hospital certificate authority is in the backup folder')
        ->and(file_get_contents($this->backupCa.'/census-ca.key'))->toBe(file_get_contents($this->certs.'/census-ca.key'));
});

it('says so, and still finishes, when the backup folder cannot be reached', function () {
    config(['census.backup.path' => $this->base.'/no-such-backup-pc']);

    $output = certificateRun();

    expect($output)->toContain('could not be reached, so the certificate authority was not copied there')
        ->and(is_file($this->certs.'/server.crt'))->toBeTrue();
});

it('fills the for-office-pcs folder: trust-certificate.bat, the authority certificate and the addresses, never a key', function () {
    $this->pc->ips = ['192.168.1.10', '10.0.0.5'];
    certificateRun();

    $files = collect(File::files($this->office))->map(fn ($f) => $f->getFilename())->sort()->values()->all();

    expect($files)->toBe(['READ-ME.txt', 'census-ca.crt', 'find-server.ps1', 'server-address.txt', 'trust-certificate.bat'])
        ->and(file_get_contents($this->office.'/census-ca.crt'))->toBe(file_get_contents($this->certs.'/census-ca.crt'))
        // The name first, then the addresses; localhost means nothing on an office PC.
        ->and(file_get_contents($this->office.'/server-address.txt'))->toBe("census-server\r\n192.168.1.10\r\n10.0.0.5\r\n");

    // cmd.exe needs Windows line endings in the .bat, whatever the copy of the repository has.
    $bat = file_get_contents($this->office.'/trust-certificate.bat');
    expect($bat)->toContain("\r\n")
        ->and(preg_match("/(?<!\r)\n/", $bat))->toBe(0)
        ->and($bat)->toContain('certutil -addstore -f Root')
        ->and($bat)->toContain('ImportEnterpriseRoots');

    foreach (File::files($this->office) as $file) {
        expect(file_get_contents($file->getPathname()))->not->toContain('PRIVATE KEY');
    }
});

it('limits the certificate folder to Administrators BEFORE any key is written', function () {
    certificateRun();

    expect($this->pc->protectCalls)->toBe(1)
        ->and($this->pc->keyExistedWhenProtected)->toBeFalse()
        ->and(is_file($this->certs.'/census-ca.key'))->toBeTrue();
});

it('writes no key at all when the folder cannot be limited to Administrators', function () {
    $this->pc->protectOk = false;

    expect(Artisan::call('census:certificate'))->toBe(1)
        ->and(Artisan::output())->toContain('could not be limited to Administrators, so no key was written. Run this as administrator')
        ->and(glob($this->certs.'/*.key'))->toBe([]);
});

it('puts the short Windows computer name in the certificate too, when it differs (names over 15 characters)', function () {
    // install.bat prints https://%COMPUTERNAME%/; gethostname() gives the full name.
    $this->pc->host = 'census-server-main';
    $this->pc->windows = 'CENSUS-SERVER-M';

    certificateRun();

    expect($this->pc->inspect()['names'])->toBe(['census-server-main', 'census-server-m', 'localhost'])
        ->and(file_get_contents($this->office.'/server-address.txt'))->toStartWith("census-server-main\r\ncensus-server-m\r\n");
});

it('keeps the keys outside the web folder, the picture backup and git', function () {
    $config = require config_path('census.php');
    $folder = str_replace('\\', '/', $config['https']['folder']);

    expect($folder)->toBe(str_replace('\\', '/', storage_path('app/https')))
        ->and(str_starts_with($folder, str_replace('\\', '/', public_path())))->toBeFalse()
        ->and(str_starts_with($folder, str_replace('\\', '/', $config['backup']['files_path'])))->toBeFalse();

    // storage/app ignores everything but private/ and public/; the office folder is ignored too.
    $ignore = file_get_contents(storage_path('app/.gitignore'));
    expect($ignore)->toContain('*')->not->toContain('https')
        ->and(file_get_contents(base_path('.gitignore')))->toContain('/for-office-pcs');
});

it('writes one audit entry for a new server certificate, without any key, and never prints a key', function () {
    $output = certificateRun();
    certificateRun(); // kept: no second entry

    $entries = AuditLog::where('action', 'https.certificate_created')->get();

    expect($entries)->toHaveCount(1)
        ->and($entries[0]->changes['names'])->toBe(['census-server', 'localhost'])
        ->and($entries[0]->changes['authority'])->toBe('created')
        ->and($entries[0]->changes['via'])->toBe('census:certificate')
        ->and(json_encode($entries[0]->changes))->not->toContain('PRIVATE')
        ->and($output)->not->toContain('PRIVATE KEY');
});

it('still makes the certificate when the audit entry cannot be written (MySQL down), and says so', function () {
    app()->instance(AuditLogger::class, new class extends AuditLogger
    {
        public function log(string $action, Model $subject, ?array $changes = null, ?User $by = null): AuditLog
        {
            throw new RuntimeException('SQLSTATE[HY000] [2002] Connection refused');
        }
    });

    $output = certificateRun();

    expect($output)->toContain('No audit entry was written: the database could not be reached. The certificate is made all the same.')
        ->and($this->pc->inspect()['from_ca'])->toBeTrue();
});

it('forgets the remembered Admin bars, so the certificate bar goes away at once', function () {
    Cache::put(AdminAlerts::KEY, ['alerts' => [['level' => 'warning', 'message' => 'old']], 'scheduler' => null], 60);

    certificateRun();

    expect(Cache::has(AdminAlerts::KEY))->toBeFalse();
});

it('makes a new authority when the old one ends within a month, says every office PC must trust it again, and updates the backup copy', function () {
    // openssl signs with the real clock, so the old authority is made to end in 10 days.
    [$cert, $key] = HttpsTestFolders::shortLivedCa(10);
    File::ensureDirectoryExists($this->certs);
    File::ensureDirectoryExists($this->backupCa);
    foreach ([$this->certs, $this->backupCa] as $dir) {
        file_put_contents($dir.'/census-ca.crt', $cert);
        file_put_contents($dir.'/census-ca.key', $key);
    }

    $output = certificateRun(['--renew' => true]);

    expect($output)->toContain('A hospital certificate authority was made (valid 10 years). Every office PC must run trust-certificate.bat once.')
        ->and(file_get_contents($this->certs.'/census-ca.crt'))->not->toBe($cert)
        ->and(HttpsTestFolders::fingerprint($this->backupCa.'/census-ca.crt'))->toBe(HttpsTestFolders::fingerprint($this->certs.'/census-ca.crt'));
});

it('never makes a server certificate that outlives its authority', function () {
    $this->freezeTime();
    $ends = now()->toImmutable()->addDays(400);

    expect($this->pc->serverDays($ends))->toBe(399)
        ->and($this->pc->serverDays(now()->toImmutable()->addDays(3650)))->toBe(825)
        ->and($this->pc->serverDays(now()->toImmutable()->addHours(20)))->toBeLessThan(1);
});
