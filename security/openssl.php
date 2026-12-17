<?php
/**
 * Menjalankan program OpenSSL tanpa shell (aman dari command injection).
 * Passphrase dikirim lewat environment variable, bukan argumen perintah.
 */
function run_openssl(array $args, array $env = []): array
{
    $env['OPENSSL_CONF'] = OPENSSL_CNF;
    $proc = proc_open(
        array_merge([OPENSSL_BIN], $args),
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        array_merge(getenv(), $env)
    );
    if (!is_resource($proc)) throw new RuntimeException('Program OpenSSL tidak dapat dijalankan.');
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($proc), $out, $err];
}

// Parameter RSA-PSS: SHA-256, MGF1-SHA-256, panjang salt 32 byte
const PSS_OPTIONS = [
    '-sha256',
    '-sigopt', 'rsa_padding_mode:pss',
    '-sigopt', 'rsa_pss_saltlen:32',
    '-sigopt', 'rsa_mgf1_md:sha256',
];
