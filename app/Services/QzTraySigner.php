<?php

namespace App\Services;

use RuntimeException;

/**
 * Sertifikat & tanda tangan digital untuk QZ Tray.
 *
 * QZ Tray menolak/menanyakan setiap permintaan cetak dari situs yang tidak bertanda tangan
 * ("Untrusted website"). Dengan sertifikat yang dipercaya QZ Tray (override.crt) dan setiap
 * permintaan ditandatangani private key di server, cetak bisa berjalan tanpa dialog tersebut.
 * Private key hanya disimpan di server (storage/app/private, tidak ikut git).
 */
class QzTraySigner
{
    public function certificatePath(): string
    {
        return config('services.qz.certificate') ?: storage_path('app/private/qz/digital-certificate.txt');
    }

    public function privateKeyPath(): string
    {
        return config('services.qz.private_key') ?: storage_path('app/private/qz/private-key.pem');
    }

    public function isConfigured(): bool
    {
        return is_readable($this->certificatePath()) && is_readable($this->privateKeyPath());
    }

    public function certificate(): ?string
    {
        return is_readable($this->certificatePath()) ? file_get_contents($this->certificatePath()) : null;
    }

    /**
     * Tanda tangan SHA512 (base64) atas teks permintaan dari QZ Tray.
     */
    public function sign(string $toSign): string
    {
        if (! is_readable($this->privateKeyPath())) {
            throw new RuntimeException('Private key QZ Tray belum dibuat. Jalankan: php artisan qz:generate-certificate');
        }

        $key = openssl_pkey_get_private(file_get_contents($this->privateKeyPath()), config('services.qz.private_key_passphrase') ?: null);
        if ($key === false) {
            throw new RuntimeException('Private key QZ Tray tidak bisa dibaca.');
        }

        if (! openssl_sign($toSign, $signature, $key, OPENSSL_ALGO_SHA512)) {
            throw new RuntimeException('Gagal menandatangani permintaan QZ Tray.');
        }

        return base64_encode($signature);
    }

    /**
     * Buat pasangan private key + sertifikat self-signed baru.
     */
    public function generate(string $commonName, string $organization, int $days = 3650): void
    {
        // PHP di Windows sering tidak menemukan openssl.cnf, jadi selalu pakai config minimal sendiri.
        $cnf = tempnam(sys_get_temp_dir(), 'qzcnf');
        file_put_contents($cnf, "[req]\ndistinguished_name = dn\nx509_extensions = v3\n[dn]\n[v3]\nbasicConstraints = CA:FALSE\nkeyUsage = digitalSignature\n");
        $options = ['config' => $cnf, 'digest_alg' => 'sha256', 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];

        try {
            $key = openssl_pkey_new($options);
            if ($key === false) {
                throw new RuntimeException('Gagal membuat private key: '.openssl_error_string());
            }

            $dn = ['commonName' => $commonName, 'organizationName' => $organization, 'countryName' => 'ID'];
            $csr = openssl_csr_new($dn, $key, $options);
            $cert = $csr === false ? false : openssl_csr_sign($csr, null, $key, $days, $options, random_int(1, PHP_INT_MAX));
            if ($cert === false) {
                throw new RuntimeException('Gagal membuat sertifikat: '.openssl_error_string());
            }

            openssl_pkey_export($key, $keyPem, null, $options);
            openssl_x509_export($cert, $certPem);
        } finally {
            @unlink($cnf);
        }

        foreach ([$this->privateKeyPath() => $keyPem, $this->certificatePath() => $certPem] as $path => $content) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0700, true);
            }
            file_put_contents($path, $content);
        }
        @chmod($this->privateKeyPath(), 0600);
    }
}
