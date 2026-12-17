<?php
/** Membuat RSA key pair. Private key dienkripsi AES-256 dengan passphrase pengguna. */
function generate_key_pair(string $passphrase): array
{
    $config = ['private_key_bits' => RSA_BITS, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
    $config['config'] = OPENSSL_CNF;

    $key = openssl_pkey_new($config);
    if ($key === false) {
        throw new RuntimeException('Gagal membuat kunci. Detail OpenSSL: ' . (openssl_error_string() ?: 'tidak ada'));
    }

    $exportConfig = $config + ['encrypt_key' => true, 'encrypt_key_cipher' => OPENSSL_CIPHER_AES_256_CBC];
    if (!openssl_pkey_export($key, $privatePem, $passphrase, $exportConfig)) {
        throw new RuntimeException('Gagal mengekspor private key.');
    }
    $publicPem = openssl_pkey_get_details($key)['key'];

    return [
        'private'     => $privatePem,
        'public'      => $publicPem,
        'fingerprint' => key_fingerprint($publicPem),
        'bits'        => RSA_BITS,
    ];
}

function key_fingerprint(string $publicPem): string
{
    $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $publicPem));
    return hash('sha256', $der);
}
