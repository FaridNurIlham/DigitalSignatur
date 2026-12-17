<?php
// Pengaturan umum aplikasi
date_default_timezone_set('Asia/Jakarta');

const APP_NAME = 'DigitalSign';
const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 MB
const RSA_BITS = 3072;

// Folder penyimpanan. Untuk produksi, pindahkan ke luar htdocs.
define('STORAGE_PATH', getenv('DS_STORAGE') ?: dirname(__DIR__) . '/storage');

// Lokasi program OpenSSL (dipakai untuk RSA-PSS)
define('OPENSSL_BIN', (function () {
    $kandidat = [
        getenv('DS_OPENSSL') ?: '',
        dirname(__DIR__, 3) . '/apache/bin/openssl.exe', // XAMPP di drive/folder mana pun
        'C:/xampp/apache/bin/openssl.exe',
        'C:/laragon/bin/apache/httpd/bin/openssl.exe',
        '/usr/bin/openssl',
        '/opt/homebrew/bin/openssl',
    ];
    foreach ($kandidat as $path) {
        if ($path !== '' && @is_file($path)) return $path;
    }
    return 'openssl'; // andalkan PATH
})());

// File konfigurasi OpenSSL bawaan project (tidak bergantung pada setelan Windows/XAMPP)
define('OPENSSL_CNF', __DIR__ . '/openssl.cnf');
