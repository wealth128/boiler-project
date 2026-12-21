<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\UsesRootLogin;
use App\Services\AdminAlerts;
use App\Services\AuditLogger;
use App\Services\HttpsCertificates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * php artisan census:certificate [--renew]
 *
 * The HTTPS certificates (Step 7h). Run by install.bat and renew-cert.bat,
 * which then point Apache at them; safe to run again.
 *
 * 1. The hospital certificate authority (CA): the one already on this server,
 *    else the copy in the backup folder (a new server after a failure), else
 *    a new one, valid 10 years.
 * 2. The server certificate (825 days) for this server's names and addresses:
 *    made when there is none, when it ends within 60 days, when the name or an
 *    address changed, or always with --renew. Office PCs need nothing for it.
 * 3. A copy of the CA in the backup folder, once.
 * 4. The for-office-pcs folder (trust-certificate.bat and the CA's .crt).
 * Before any of it, the certificate folder is limited to Administrators and
 * SYSTEM, so a key is never readable by other users, even after a failure.
 *
 * Writes the audit entry "https.certificate_created" when it made a server
 * certificate. Never shows or logs a private key.
 */
class CertificateCommand extends Command
{
    use UsesRootLogin;

    protected $signature = 'census:certificate
                            {--renew : Make a new server certificate now, even if the one there is still good}';

    protected $description = 'Make the HTTPS certificates: the hospital certificate authority (once) and the server certificate';

    public function handle(HttpsCertificates $https, AuditLogger $audit): int
    {
        if (! extension_loaded('openssl')) {
            $this->error('The PHP extension openssl is off, so no certificate can be made. Turn it on (Laragon: Menu > PHP > Extensions), then try again.');

            return self::FAILURE;
        }

        $backupFolder = rtrim((string) config('census.backup.path'), '\\/');

        // Limit the folder to Administrators and SYSTEM BEFORE any key is written,
        // so a key is never readable by other users, even if a later step fails.
        // New files in the folder take over these rights.
        try {
            File::ensureDirectoryExists($https->folder());
        } catch (Throwable $e) {
            $this->error('Stopped: '.$e->getMessage());

            return self::FAILURE;
        }

        $protected = $https->protectFolder();

        if (! $protected) {
            $this->error('Stopped: the rights on '.$https->folder().' could not be limited to Administrators, so no key was written. Run this as administrator (install.bat and renew-cert.bat do).');

            return self::FAILURE;
        }

        try {
            $ca = $https->ensureCa($backupFolder);
            $this->sayCa($ca);

            $reason = $this->option('renew') ? 'you asked for a new one' : $https->serverNeedsNew();

            if ($reason === null) {
                $info = (array) $https->inspect();
                $this->info('OK  The server certificate is still good until '.$info['valid_to']->format('d-M-Y').'. It was kept.');
            } else {
                $info = $https->makeServerCertificate();
                $this->info("OK  A new server certificate was made ({$reason}).");
                $this->line('    Valid until '.$info['valid_to']->format('d-M-Y').', for:');
                $this->line('    '.implode(', ', [...$info['names'], ...$info['addresses']]));

                $this->audit($audit, [
                    'label' => 'HTTPS server certificate made, valid until '.$info['valid_to']->format('d-M-Y'),
                    'reason' => $reason,
                    'authority' => $ca,
                    'names' => $info['names'],
                    'addresses' => $info['addresses'],
                    'valid_until' => $info['valid_to']->toDateString(),
                ]);
            }

            $this->sayBackup($https->copyCaToBackup($backupFolder), $backupFolder);

            $office = $https->writeOfficeFolder();
            $this->info('OK  The folder for the office PCs is ready: '.$office);
            $this->line('    Copy it to a USB stick. On each office PC, right-click trust-certificate.bat and choose "Run as administrator".');
        } catch (Throwable $e) {
            $this->error('Stopped: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('OK  Only Administrators and the web server can open '.$https->folder());

        // The yellow bar about an ending certificate goes away at once (the bars are
        // remembered in the database cache; if MySQL is down they expire within a minute).
        try {
            AdminAlerts::forget();
        } catch (Throwable) {
            // Nothing to do.
        }

        return self::SUCCESS;
    }

    /**
     * The audit entry. A certificate is still good when MySQL is not running
     * (renew-cert.bat on a server whose database is down): then it says so.
     *
     * @param  array<string, mixed>  $changes
     */
    private function audit(AuditLogger $audit, array $changes): void
    {
        try {
            $this->auditSystem($audit, 'https.certificate_created', $changes);
        } catch (Throwable) {
            $this->warn('WARNING  No audit entry was written: the database could not be reached. The certificate is made all the same.');
        }
    }

    private function sayCa(string $ca): void
    {
        match ($ca) {
            'kept' => $this->info('OK  The hospital certificate authority is already on this server.'),
            'from_backup' => $this->info('OK  The hospital certificate authority was taken from the backup folder. Office PCs that trusted it before need nothing.'),
            default => $this->warn('NEW  A hospital certificate authority was made (valid 10 years). Every office PC must run trust-certificate.bat once.'),
        };
    }

    private function sayBackup(string $result, string $folder): void
    {
        match ($result) {
            'copied' => $this->info('OK  A copy of the hospital certificate authority is in the backup folder ('.HttpsCertificates::BACKUP_FOLDER.'), for a new server.'),
            'already' => $this->info('OK  The backup folder already has the copy of the hospital certificate authority.'),
            'different' => $this->warn('WARNING  The backup folder holds a DIFFERENT certificate authority in '.HttpsCertificates::BACKUP_FOLDER.'. It was left as it is: tell IT which one the office PCs trust.'),
            default => $this->warn("WARNING  The backup folder ({$folder}) could not be reached, so the certificate authority was not copied there. Run this again when it can be reached."),
        };
    }
}
