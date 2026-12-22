<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use OpenSSLAsymmetricKey;
use OpenSSLCertificate;
use RuntimeException;
use Throwable;

/**
 * The HTTPS certificates of the server (Step 7h).
 *
 * - A private "hospital certificate authority" (CA), made once, valid 10
 *   years. Each office PC trusts it once with trust-certificate.bat.
 * - A server certificate signed by that CA, valid 825 days, for the computer
 *   name, its full name (if it has one), the extra names in .env
 *   (HTTPS_EXTRA_NAMES), localhost and the server's IP addresses. A new one
 *   (renew-cert.bat) needs nothing on the office PCs.
 *
 * Made with PHP's openssl extension (the install already requires it), so no
 * other program is needed. The files stay in config('census.https.folder'),
 * outside the web folder and outside the picture zip of the backups. On
 * Windows only Administrators and SYSTEM (the web server) can open that
 * folder. A copy of the CA goes into the backup folder once, so a new server
 * reuses it and the office PCs need nothing.
 *
 * Nothing here ever prints, logs or returns a private key.
 *
 * The protected methods at the bottom (computer name, addresses, folder
 * rights) let tests stand in for the PC.
 */
class HttpsCertificates
{
    public const CA_DAYS = 3650;

    public const SERVER_DAYS = 825;

    /** System health shows a Warning this many days before the server certificate ends. */
    public const WARN_DAYS = 60;

    /** Admin sees a yellow bar this many days before it ends. */
    public const BAR_DAYS = 30;

    public const CA_CERT = 'census-ca.crt';

    public const CA_KEY = 'census-ca.key';

    public const SERVER_CERT = 'server.crt';

    public const SERVER_KEY = 'server.key';

    /** The CA copy inside the backup folder. */
    public const BACKUP_FOLDER = 'https-ca';

    /** The file in the office folder with the server's addresses, one per line. */
    public const ADDRESS_FILE = 'server-address.txt';

    /** The name office PCs see in Windows' list of trusted authorities. */
    public const CA_NAME = 'Patient Census Hospital CA';

    private const CA_BITS = 3072;

    private const SERVER_BITS = 2048;

    private const RENEW_TODO = 'Tell IT: run renew-cert.bat on the server. The office PCs need nothing.';

    private bool $fullNameLookedUp = false;

    private ?string $fullNameFound = null;

    // --- Making the certificates ------------------------------------------------

    /**
     * Make sure the CA is in the certificate folder: the one already there, else
     * the copy in the backup folder, else a new one.
     *
     * @return 'kept'|'from_backup'|'created'
     */
    public function ensureCa(?string $backupFolder): string
    {
        File::ensureDirectoryExists($this->folder());

        if ($this->caUsable($this->read(self::CA_CERT), $this->read(self::CA_KEY))) {
            return 'kept';
        }

        if ($backupFolder !== null && $backupFolder !== '') {
            $dir = $backupFolder.DIRECTORY_SEPARATOR.self::BACKUP_FOLDER;
            $cert = $this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_CERT);
            $key = $this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_KEY);

            if ($this->caUsable($cert, $key)) {
                $this->write(self::CA_KEY, (string) $key);
                $this->write(self::CA_CERT, (string) $cert);

                return 'from_backup';
            }
        }

        $config = $this->configFile([], []);

        try {
            $key = $this->newKey(self::CA_BITS, $config);
            $dn = ['commonName' => self::CA_NAME, 'organizationName' => (string) config('app.name')];
            $csr = $this->openssl(fn () => openssl_csr_new($dn, $key, $this->args($config)), 'make the request for the certificate authority');
            $cert = $this->openssl(fn () => openssl_csr_sign($csr, null, $key, self::CA_DAYS, $this->args($config, 'v3_ca'), $this->serial()), 'sign the certificate authority');

            $this->write(self::CA_KEY, $this->exportKey($key, $config));
            $this->write(self::CA_CERT, $this->exportCert($cert));
        } finally {
            @unlink($config);
        }

        return 'created';
    }

    /**
     * A new server certificate from the CA, for this server's names and
     * addresses now. Returns what inspect() says about it.
     *
     * @return array{valid_from: CarbonImmutable, valid_to: CarbonImmutable, names: list<string>, addresses: list<string>, from_ca: bool|null}
     */
    public function makeServerCertificate(): array
    {
        $caCert = $this->read(self::CA_CERT);
        $caKey = $this->read(self::CA_KEY);

        if (! $this->caUsable($caCert, $caKey)) {
            throw new RuntimeException('The hospital certificate authority is missing or no longer valid. Run install.bat on the server.');
        }

        $caEnds = $this->validTo((string) $caCert);
        $days = $this->serverDays($caEnds);

        if ($days < 1) {
            throw new RuntimeException('The hospital certificate authority ends on '.$caEnds->format('d-M-Y').'. A new one is needed: see "HTTPS" in the operations guide.');
        }

        $names = $this->wantedNames();
        $addresses = $this->wantedAddresses();
        $config = $this->configFile($names, $addresses);

        try {
            $key = $this->newKey(self::SERVER_BITS, $config);
            $dn = ['commonName' => $names[0]];
            $csr = $this->openssl(fn () => openssl_csr_new($dn, $key, $this->args($config)), 'make the request for the server certificate');
            $cert = $this->openssl(fn () => openssl_csr_sign($csr, (string) $caCert, (string) $caKey, $days, $this->args($config, 'v3_server'), $this->serial()), 'sign the server certificate');

            $this->write(self::SERVER_KEY, $this->exportKey($key, $config));
            $this->write(self::SERVER_CERT, $this->exportCert($cert));
        } finally {
            @unlink($config);
        }

        return (array) $this->inspect();
    }

    /** 825 days, but never past the day before the CA ends (a certificate cannot outlive its CA). */
    public function serverDays(CarbonImmutable $caEnds): int
    {
        return min(self::SERVER_DAYS, $this->daysLeft($caEnds) - 1);
    }

    /**
     * Why a new server certificate is needed now, in a few plain words, or
     * null when the one there is still good.
     */
    public function serverNeedsNew(): ?string
    {
        try {
            $info = $this->inspect();
        } catch (Throwable) {
            return 'the one there cannot be read';
        }

        if ($info === null) {
            return 'there is none yet';
        }

        if ($info['from_ca'] !== true) {
            return 'the one there was not made by the hospital certificate authority';
        }

        if ($this->daysLeft($info['valid_to']) <= self::WARN_DAYS) {
            return 'the one there ends on '.$info['valid_to']->format('d-M-Y');
        }

        foreach ($this->wantedNames() as $name) {
            if (! in_array($name, $info['names'], true)) {
                return "the name {$name} is not in the one there";
            }
        }

        foreach ($this->wantedAddresses() as $address) {
            if (! in_array($address, $info['addresses'], true)) {
                return "the address {$address} is not in the one there";
            }
        }

        return null;
    }

    /**
     * Put the CA into the backup folder once, so a new server can reuse it.
     *
     * @return 'copied'|'already'|'different'|'unreachable'
     */
    public function copyCaToBackup(?string $backupFolder): string
    {
        if ($backupFolder === null || $backupFolder === '' || ! is_dir($backupFolder)) {
            return 'unreachable';
        }

        $cert = (string) $this->read(self::CA_CERT);
        $key = (string) $this->read(self::CA_KEY);
        $dir = $backupFolder.DIRECTORY_SEPARATOR.self::BACKUP_FOLDER;
        $there = $this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_CERT);

        if ($there !== null && trim($there) !== '') {
            $works = $this->caUsable($there, $this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_KEY));

            if ($works && $this->sameCertificate($there, $cert)) {
                return 'already';
            }

            // Another authority that still works may be the one the office PCs trust: never replace it.
            // A copy that ended or has a damaged key is replaced by this one.
            if ($works) {
                return 'different';
            }
        }

        try {
            File::ensureDirectoryExists($dir);
        } catch (Throwable) {
            return 'unreachable';
        }

        if (@file_put_contents($dir.DIRECTORY_SEPARATOR.self::CA_KEY, $key) === false
            || @file_put_contents($dir.DIRECTORY_SEPARATOR.self::CA_CERT, $cert) === false
            || ! $this->caUsable($this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_CERT), $this->readFrom($dir.DIRECTORY_SEPARATOR.self::CA_KEY))) {
            return 'unreachable';
        }

        return 'copied';
    }

    /**
     * Fill the folder the custodian copies to a USB stick: trust-certificate.bat
     * and its helper, the CA's .crt file (never a key) and the server's addresses.
     * Returns the folder.
     */
    public function writeOfficeFolder(): string
    {
        $folder = (string) config('census.https.office_folder');
        File::ensureDirectoryExists($folder);

        foreach (File::files((string) config('census.https.office_templates')) as $template) {
            // cmd.exe needs Windows line endings, whatever the copy of the repository has.
            $text = preg_replace("/\r\n|\r|\n/", "\r\n", (string) file_get_contents($template->getPathname()));
            $this->writeFile($folder.DIRECTORY_SEPARATOR.$template->getFilename(), (string) $text);
        }

        $this->writeFile($folder.DIRECTORY_SEPARATOR.self::CA_CERT, (string) $this->read(self::CA_CERT));
        $this->writeFile($folder.DIRECTORY_SEPARATOR.self::ADDRESS_FILE, implode("\r\n", $this->officeAddresses())."\r\n");

        return $folder;
    }

    /**
     * The names and addresses an office PC may use, the computer name first.
     *
     * @return list<string>
     */
    public function officeAddresses(): array
    {
        $names = array_values(array_filter($this->wantedNames(), fn (string $name): bool => $name !== 'localhost'));

        return [...$names, ...$this->addresses()];
    }

    // --- Reading them -------------------------------------------------------------

    /**
     * Step 7h-3: every name and address in the server certificate, in small
     * letters: the names the system answers to on the server
     * (AnswerOnlyToServerNames). Null when there is no certificate, or it
     * cannot be read or has no names: then no name is refused (System health
     * shows the certificate problem). Only the names are read, nothing is
     * checked against the CA, so this stays fast for every request.
     *
     * @return list<string>|null
     */
    public function serverHosts(): ?array
    {
        try {
            $pem = $this->read(self::SERVER_CERT);
        } catch (RuntimeException) {
            return null;
        }

        $data = $pem === null ? false : @openssl_x509_parse($pem);

        if ($data === false) {
            return null;
        }

        [$names, $addresses] = $this->altNames((string) ($data['extensions']['subjectAltName'] ?? ''));
        $hosts = array_values(array_unique(array_map('strtolower', [...$names, ...$addresses])));

        return $hosts === [] ? null : $hosts;
    }

    /**
     * The server certificate: its dates, names and addresses, and whether the
     * CA in the folder signed it (null when there is no CA file). Null when
     * there is no certificate. Throws when the file is there but cannot be read.
     *
     * @return array{valid_from: CarbonImmutable, valid_to: CarbonImmutable, names: list<string>, addresses: list<string>, from_ca: bool|null}|null
     */
    public function inspect(): ?array
    {
        $pem = $this->read(self::SERVER_CERT);

        if ($pem === null) {
            return null;
        }

        $data = @openssl_x509_parse($pem);

        if ($data === false) {
            throw new RuntimeException('The server certificate file is damaged.');
        }

        [$names, $addresses] = $this->altNames((string) ($data['extensions']['subjectAltName'] ?? ''));
        $ca = $this->read(self::CA_CERT);

        return [
            'valid_from' => $this->time((int) $data['validFrom_time_t']),
            'valid_to' => $this->time((int) $data['validTo_time_t']),
            'names' => $names,
            'addresses' => $addresses,
            'from_ca' => $ca === null ? null : @openssl_x509_verify($pem, $ca) === 1,
        ];
    }

    /**
     * The System health line "HTTPS certificate".
     *
     * @return array{status: string, detail: string, todo: string}
     */
    public function health(): array
    {
        try {
            $info = $this->inspect();
        } catch (Throwable) {
            return $this->result(HealthChecker::PROBLEM, 'The server certificate cannot be read.', self::RENEW_TODO);
        }

        if ($info === null) {
            if ($this->httpsExpected()) {
                return $this->result(HealthChecker::PROBLEM, 'HTTPS is switched on, but the server certificate file is missing.', 'Tell IT: run renew-cert.bat on the server.');
            }

            return $this->result(HealthChecker::WARNING, 'HTTPS is not set up. The system runs on plain http://, so what is typed (also passwords) crosses the network unprotected.', 'Tell IT: run install.bat on the server again. It sets up HTTPS (operations guide, "HTTPS").');
        }

        $ends = $info['valid_to']->format('d-M-Y');
        $daysLeft = $this->daysLeft($info['valid_to']);
        $name = $this->computerName();
        $here = $this->addresses();
        $missing = array_values(array_diff($here, $info['addresses']));

        if ($daysLeft < 0 || $info['valid_to']->lessThanOrEqualTo(now())) {
            return $this->result(HealthChecker::PROBLEM, "The server certificate expired on {$ends}. Browsers show a warning instead of the Log in page.", self::RENEW_TODO);
        }

        if ($info['from_ca'] === false) {
            return $this->result(HealthChecker::PROBLEM, 'The server certificate was not made by the hospital certificate authority, so the office PCs do not trust it.', self::RENEW_TODO);
        }

        if (! in_array($name, $info['names'], true)) {
            return $this->result(HealthChecker::PROBLEM, "This server is now called {$name}, but the certificate is for ".$this->listText($info['names']).'. Browsers show a warning.', self::RENEW_TODO);
        }

        if ($here !== [] && count($missing) === count($here)) {
            return $this->result(HealthChecker::PROBLEM, 'The certificate does not have this server\'s address ('.$this->listText($here).'). A browser that opens the address shows a warning.', self::RENEW_TODO);
        }

        if ($daysLeft <= self::WARN_DAYS) {
            return $this->result(HealthChecker::WARNING, "The server certificate ends on {$ends}, in {$daysLeft} ".($daysLeft === 1 ? 'day' : 'days').'.', 'Tell IT: run renew-cert.bat on the server before then. The office PCs need nothing.');
        }

        if ($missing !== []) {
            return $this->result(HealthChecker::WARNING, 'The address '.$this->listText($missing).' is not in the certificate. A browser that opens https://'.$missing[0].'/ shows a warning.', self::RENEW_TODO);
        }

        if (! config('session.secure')) {
            return $this->result(HealthChecker::WARNING, 'The certificate is good, but the login cookie may still travel over plain http:// (SESSION_SECURE_COOKIE is off).', 'Tell IT: run install.bat on the server again. It writes the HTTPS settings.');
        }

        return $this->result(HealthChecker::OK, "Valid until {$ends}, for ".$this->listText([...$info['names'], ...$info['addresses']]).'.', 'Nothing to do.');
    }

    /**
     * The Admin bar: yellow from 30 days before the server certificate ends,
     * red once it has ended. Null otherwise (also when there is none).
     *
     * @return array{level: string, message: string, link: string}|null
     */
    public function alert(): ?array
    {
        try {
            $info = $this->inspect();
        } catch (Throwable) {
            return null;
        }

        if ($info === null) {
            return null;
        }

        $ends = $info['valid_to']->format('d-M-Y');
        $daysLeft = $this->daysLeft($info['valid_to']);

        if ($info['valid_to']->lessThanOrEqualTo(now())) {
            return ['level' => 'error', 'message' => "The HTTPS certificate expired on {$ends}. Browsers show a warning. Tell IT to run renew-cert.bat on the server.", 'link' => 'health'];
        }

        if ($daysLeft <= self::BAR_DAYS) {
            return ['level' => 'warning', 'message' => "The HTTPS certificate ends on {$ends} (in {$daysLeft} ".($daysLeft === 1 ? 'day' : 'days').'). Tell IT to run renew-cert.bat on the server.', 'link' => 'health'];
        }

        return null;
    }

    /**
     * Only Administrators and SYSTEM (the web server) may open the certificate
     * folder: it holds the two private keys. Returns false when that failed.
     */
    public function protectFolder(): bool
    {
        return $this->restrictToAdministrators($this->folder());
    }

    /** The computer name, small letters (Windows names are not case-sensitive). */
    public function computerName(): string
    {
        return strtolower(trim($this->hostName()));
    }

    /** @return list<string> the names the server certificate should have, the computer name first */
    public function wantedNames(): array
    {
        $extra = array_map('trim', explode(',', strtolower((string) config('census.https.extra_names'))));
        $names = [$this->computerName(), strtolower(trim($this->windowsName())), (string) $this->fullName(), ...$extra, 'localhost'];

        return array_values(array_unique(array_filter($names, fn (string $name): bool => self::validName($name))));
    }

    /** @return list<string> the addresses the server certificate should have */
    public function wantedAddresses(): array
    {
        return array_values(array_unique(['127.0.0.1', ...$this->addresses()]));
    }

    public static function validName(string $name): bool
    {
        return strlen($name) <= 253
            && preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $name) === 1;
    }

    public function folder(): string
    {
        return rtrim((string) config('census.https.folder'), '\\/');
    }

    public function path(string $file): string
    {
        return $this->folder().DIRECTORY_SEPARATOR.$file;
    }

    // --- Pieces ----------------------------------------------------------------------

    /** The CA files are a pair that still has a month to go. */
    private function caUsable(?string $cert, ?string $key): bool
    {
        if ($cert === null || $key === null || trim($cert) === '' || trim($key) === '') {
            return false;
        }

        $data = @openssl_x509_parse($cert);

        if ($data === false || ! str_contains((string) ($data['extensions']['basicConstraints'] ?? ''), 'CA:TRUE')) {
            return false;
        }

        return $this->time((int) $data['validTo_time_t'])->greaterThan(now()->addDays(30))
            && @openssl_x509_check_private_key($cert, $key) === true;
    }

    private function sameCertificate(string $a, string $b): bool
    {
        $fa = @openssl_x509_fingerprint($a, 'sha256');
        $fb = @openssl_x509_fingerprint($b, 'sha256');

        return $fa !== false && $fa === $fb;
    }

    private function validTo(string $pem): CarbonImmutable
    {
        $data = @openssl_x509_parse($pem);

        return $this->time((int) ($data['validTo_time_t'] ?? 0));
    }

    private function time(int $timestamp): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp($timestamp, (string) config('app.timezone'));
    }

    /** Whole days from now to the end; negative once it has ended. */
    private function daysLeft(CarbonImmutable $end): int
    {
        return (int) floor(now()->diffInSeconds($end, false) / 86400);
    }

    /** APP_URL starts with https:// or the login cookie is limited to HTTPS. */
    private function httpsExpected(): bool
    {
        return str_starts_with(strtolower((string) config('app.url')), 'https://') || (bool) config('session.secure');
    }

    /**
     * "DNS:census-server, DNS:localhost, IP Address:127.0.0.1" as names and addresses.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function altNames(string $text): array
    {
        $names = [];
        $addresses = [];

        foreach (array_filter(array_map('trim', explode(',', $text))) as $part) {
            if (str_starts_with($part, 'DNS:')) {
                $names[] = strtolower(substr($part, 4));
            } elseif (str_starts_with($part, 'IP Address:')) {
                $addresses[] = substr($part, 11);
            }
        }

        return [$names, $addresses];
    }

    /** @param  list<string>  $items */
    private function listText(array $items): string
    {
        return implode(', ', $items);
    }

    /** @return array{status: string, detail: string, todo: string} */
    private function result(string $status, string $detail, string $todo): array
    {
        return ['status' => $status, 'detail' => $detail, 'todo' => $todo];
    }

    /**
     * An openssl.cnf just for this run: PHP on Windows has no usable default
     * one. The server section carries the names and addresses.
     *
     * @param  list<string>  $names
     * @param  list<string>  $addresses
     */
    private function configFile(array $names, array $addresses): string
    {
        $alt = [];

        foreach (array_values($names) as $i => $name) {
            $alt[] = 'DNS.'.($i + 1).' = '.$name;
        }

        foreach (array_values($addresses) as $i => $address) {
            $alt[] = 'IP.'.($i + 1).' = '.$address;
        }

        $text = implode("\n", [
            '[ req ]',
            'distinguished_name = req_dn',
            '[ req_dn ]',
            '[ v3_ca ]',
            'basicConstraints = critical, CA:TRUE, pathlen:0',
            'keyUsage = critical, keyCertSign, cRLSign',
            'subjectKeyIdentifier = hash',
            '[ v3_server ]',
            'basicConstraints = critical, CA:FALSE',
            'keyUsage = critical, digitalSignature, keyEncipherment',
            'extendedKeyUsage = serverAuth',
            'subjectKeyIdentifier = hash',
            'authorityKeyIdentifier = keyid:always',
            ...($alt === [] ? [] : ['subjectAltName = @alt_names', '[ alt_names ]', ...$alt]),
        ])."\n";

        $path = tempnam(sys_get_temp_dir(), 'census-ssl-');

        if ($path === false || file_put_contents($path, $text) === false) {
            throw new RuntimeException('A temporary file for the certificate settings could not be written.');
        }

        return $path;
    }

    /** @return array<string, mixed> */
    private function args(string $config, ?string $extensions = null): array
    {
        return array_filter([
            'config' => $config,
            'digest_alg' => 'sha256',
            'x509_extensions' => $extensions,
        ]);
    }

    private function newKey(int $bits, string $config): OpenSSLAsymmetricKey
    {
        return $this->openssl(fn () => openssl_pkey_new([
            'config' => $config,
            'private_key_bits' => $bits,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]), 'make a new key');
    }

    private function exportKey(OpenSSLAsymmetricKey $key, string $config): string
    {
        $pem = '';
        $this->openssl(function () use ($key, &$pem, $config) {
            return openssl_pkey_export($key, $pem, null, ['config' => $config]);
        }, 'save the key');

        return $pem;
    }

    private function exportCert(OpenSSLCertificate $cert): string
    {
        $pem = '';
        $this->openssl(function () use ($cert, &$pem) {
            return openssl_x509_export($cert, $pem);
        }, 'save the certificate');

        return $pem;
    }

    /** A random serial number, so no two certificates of this CA share one. */
    private function serial(): int
    {
        return random_int(1, PHP_INT_MAX);
    }

    /**
     * Run one openssl call. PHP keeps old openssl messages (also harmless ones
     * about its missing default settings file), so they are cleared first and
     * only the last new one is shown when the call fails.
     *
     * @template T
     *
     * @param  callable(): (T|false)  $call
     * @return T
     */
    private function openssl(callable $call, string $what): mixed
    {
        while (openssl_error_string() !== false) {
            // Clear the queue.
        }

        $result = $call();

        if ($result === false) {
            $last = null;

            while (($message = openssl_error_string()) !== false) {
                $last = $message;
            }

            throw new RuntimeException("OpenSSL could not {$what}".($last === null ? '.' : ": {$last}."));
        }

        return $result;
    }

    private function read(string $file): ?string
    {
        return $this->readFrom($this->path($file));
    }

    /** The file's text; null when there is no such file. Throws when it is there but cannot be read. */
    private function readFrom(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $text = @file_get_contents($path);

        if ($text === false) {
            throw new RuntimeException('The file '.basename($path).' cannot be read.');
        }

        return $text;
    }

    private function write(string $file, string $text): void
    {
        $this->writeFile($this->path($file), $text);
    }

    /** Write to a new file next to it first, then put it in place, so a half-written file never replaces a good one. */
    private function writeFile(string $path, string $text): void
    {
        $temporary = $path.'.new';

        if (@file_put_contents($temporary, $text) === false || ! @rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException('The file '.$path.' could not be written.');
        }
    }

    // --- The PC (tests replace these) ------------------------------------------------

    protected function hostName(): string
    {
        return (string) gethostname();
    }

    /**
     * Windows' short computer name (%COMPUTERNAME%, at most 15 characters).
     * install.bat prints the address with it, and for a longer computer name it
     * differs from gethostname(), so the certificate carries both.
     */
    protected function windowsName(): string
    {
        return (string) getenv('COMPUTERNAME');
    }

    /**
     * The computer's full name on the network (e.g. census-server.hospital.local),
     * if it has one. Looked up once per run: a slow name server would otherwise
     * slow every step.
     */
    protected function fullName(): ?string
    {
        if ($this->fullNameLookedUp) {
            return $this->fullNameFound;
        }

        $this->fullNameLookedUp = true;
        $name = $this->computerName();
        $address = $this->addresses()[0] ?? null;

        if ($address === null) {
            return null;
        }

        $full = strtolower((string) @gethostbyaddr($address));

        return $this->fullNameFound = str_starts_with($full, $name.'.') ? $full : null;
    }

    /**
     * This PC's IPv4 addresses on the network (not 127.x, not the 169.254.x
     * Windows uses when it got none).
     *
     * @return list<string>
     */
    protected function addresses(): array
    {
        $all = @gethostbynamel($this->hostName()) ?: [];

        return array_values(array_unique(array_filter($all, fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && ! str_starts_with($ip, '127.')
            && ! str_starts_with($ip, '169.254.'))));
    }

    /** Windows: icacls, inheritance off, full control for Administrators (S-1-5-32-544) and SYSTEM (S-1-5-18) only. */
    protected function restrictToAdministrators(string $folder): bool
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $ok = @chmod($folder, 0700);

            foreach ([self::CA_KEY, self::SERVER_KEY] as $key) {
                if (is_file($this->path($key))) {
                    $ok = @chmod($this->path($key), 0600) && $ok;
                }
            }

            return $ok;
        }

        $result = Process::timeout(60)->run([
            'icacls', $folder, '/inheritance:r',
            '/grant:r', '*S-1-5-32-544:(OI)(CI)F',
            '/grant:r', '*S-1-5-18:(OI)(CI)F',
        ]);

        return $result->successful();
    }
}
