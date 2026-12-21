<?php

namespace Tests\Support;

use App\Services\HttpsCertificates;

/**
 * Stands in for the server PC in the HTTPS tests (Step 7h): its computer
 * name, full name and IP addresses, and the folder rights (icacls is never
 * run). The certificates themselves are made for real, with PHP's openssl,
 * in a folder under storage/framework/testing.
 */
class FakeHttpsCertificates extends HttpsCertificates
{
    public string $host = 'CENSUS-SERVER';

    /** %COMPUTERNAME%: the same as the host name unless a test sets a long name. */
    public ?string $windows = null;

    /** Did a key file already exist when the folder rights were set? */
    public bool $keyExistedWhenProtected = false;

    public ?string $full = null;

    /** @var list<string> */
    public array $ips = ['192.168.1.10'];

    public bool $protectOk = true;

    public int $protectCalls = 0;

    protected function hostName(): string
    {
        return $this->host;
    }

    protected function windowsName(): string
    {
        return $this->windows ?? $this->host;
    }

    protected function fullName(): ?string
    {
        return $this->full;
    }

    protected function addresses(): array
    {
        return $this->ips;
    }

    protected function restrictToAdministrators(string $folder): bool
    {
        $this->protectCalls++;
        $this->keyExistedWhenProtected = $this->keyExistedWhenProtected
            || is_file($folder.'/'.self::CA_KEY) || is_file($folder.'/'.self::SERVER_KEY);

        return $this->protectOk;
    }
}

/** A folder layout for one HTTPS test: certificates, backups and the office folder. */
final class HttpsTestFolders
{
    public static function use(string $base): void
    {
        config([
            'census.https.folder' => $base.'/certs',
            'census.https.office_folder' => $base.'/for-office-pcs',
            'census.backup.path' => $base.'/backups',
            'census.https.extra_names' => '',
        ]);

        @mkdir($base.'/backups', 0755, true);
    }

    /** The SHA-256 fingerprint of a certificate file. */
    public static function fingerprint(string $path): string
    {
        return (string) openssl_x509_fingerprint((string) file_get_contents($path), 'sha256');
    }

    /**
     * A CA certificate and key (PEM) that end in $days days (openssl signs
     * with the real clock, so this is how a test gets one that ends soon).
     *
     * @return array{0: string, 1: string}
     */
    public static function shortLivedCa(int $days, string $name = 'Short-lived test CA'): array
    {
        $config = tempnam(sys_get_temp_dir(), 'census-test-ssl-');
        file_put_contents($config, "[ req ]\ndistinguished_name = req_dn\n[ req_dn ]\n[ v3_ca ]\nbasicConstraints = critical, CA:TRUE\nkeyUsage = critical, keyCertSign, cRLSign\nsubjectKeyIdentifier = hash\n");

        try {
            $key = openssl_pkey_new(['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            $dn = ['commonName' => $name];
            $csr = openssl_csr_new($dn, $key, ['config' => $config, 'digest_alg' => 'sha256']);
            $cert = openssl_csr_sign($csr, null, $key, $days, ['config' => $config, 'digest_alg' => 'sha256', 'x509_extensions' => 'v3_ca'], random_int(1, PHP_INT_MAX));
            openssl_x509_export($cert, $certPem);
            openssl_pkey_export($key, $keyPem, null, ['config' => $config]);
        } finally {
            @unlink($config);
        }

        return [$certPem, $keyPem];
    }

    /**
     * A server certificate for $names signed by the given CA (PEM), valid $days days.
     *
     * @param  list<string>  $names
     * @param  list<string>  $addresses
     * @return array{0: string, 1: string}
     */
    public static function serverCertificate(string $caCert, string $caKey, int $days, array $names, array $addresses): array
    {
        $alt = [];
        foreach ($names as $i => $n) {
            $alt[] = 'DNS.'.($i + 1).' = '.$n;
        }
        foreach ($addresses as $i => $a) {
            $alt[] = 'IP.'.($i + 1).' = '.$a;
        }

        $config = tempnam(sys_get_temp_dir(), 'census-test-ssl-');
        file_put_contents($config, "[ req ]\ndistinguished_name = req_dn\n[ req_dn ]\n[ v3_server ]\nbasicConstraints = critical, CA:FALSE\nextendedKeyUsage = serverAuth\nsubjectAltName = @alt_names\n[ alt_names ]\n".implode("\n", $alt)."\n");

        try {
            $key = openssl_pkey_new(['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            $dn = ['commonName' => $names[0]];
            $csr = openssl_csr_new($dn, $key, ['config' => $config, 'digest_alg' => 'sha256']);
            $cert = openssl_csr_sign($csr, $caCert, $caKey, $days, ['config' => $config, 'digest_alg' => 'sha256', 'x509_extensions' => 'v3_server'], random_int(1, PHP_INT_MAX));
            openssl_x509_export($cert, $certPem);
            openssl_pkey_export($key, $keyPem, null, ['config' => $config]);
        } finally {
            @unlink($config);
        }

        return [$certPem, $keyPem];
    }
}
