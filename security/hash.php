<?php
function sha256_file_hex(string $path): string
{
    $hash = hash_file('sha256', $path);
    if ($hash === false) throw new RuntimeException('Gagal membaca file untuk hashing.');
    return $hash;
}
