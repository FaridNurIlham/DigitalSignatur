<?php
require_once __DIR__ . '/openssl.php';

/** true jika signature cocok dengan dokumen dan public key. */
function verify_document(string $documentPath, string $signature, string $publicPem): bool
{
    $key = openssl_pkey_get_public($publicPem);
    if ($key === false || openssl_pkey_get_details($key)['type'] !== OPENSSL_KEYTYPE_RSA) {
        throw new RuntimeException('Public key RSA tidak valid.');
    }
    $keyFile = tempnam(sys_get_temp_dir(), 'pub');
    $sigFile = tempnam(sys_get_temp_dir(), 'sig');
    try {
        file_put_contents($keyFile, $publicPem);
        file_put_contents($sigFile, $signature);
        [$code, $out, $err] = run_openssl(array_merge(['dgst'], PSS_OPTIONS, [
            '-verify', $keyFile, '-signature', $sigFile, $documentPath,
        ]));
        if ($code === 0 && str_contains($out, 'Verified OK')) return true;
        if (str_contains($out . $err, 'Verification') ) return false;
        error_log($err);
        throw new RuntimeException('Verifikasi tidak dapat dijalankan. Periksa instalasi OpenSSL.');
    } finally {
        @unlink($keyFile);
        @unlink($sigFile);
    }
}
