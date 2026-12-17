<?php
require_once __DIR__ . '/openssl.php';

/** Menandatangani dokumen (SHA-256 + RSA-PSS). Mengembalikan signature biner. */
function sign_document(string $documentPath, string $privateKeyPath, string $passphrase): string
{
    // Cek passphrase dulu agar pesan error jelas
    if (openssl_pkey_get_private(file_get_contents($privateKeyPath), $passphrase) === false) {
        throw new RuntimeException('Passphrase private key salah.');
    }
    $out = tempnam(sys_get_temp_dir(), 'sig');
    try {
        [$code, , $err] = run_openssl(
            array_merge(['dgst'], PSS_OPTIONS, [
                '-sign', $privateKeyPath, '-passin', 'env:DS_PASSPHRASE', '-out', $out, $documentPath,
            ]),
            ['DS_PASSPHRASE' => $passphrase]
        );
        $signature = file_get_contents($out);
        if ($code !== 0 || !$signature) {
            error_log($err);
            throw new RuntimeException('Proses tanda tangan gagal.');
        }
        return $signature;
    } finally {
        @unlink($out);
    }
}
