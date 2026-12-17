# DigitalSign
Sistem tanda tangan digital dan verifikasi dokumen (RSA-PSS 3072 bit + SHA-256).

## Cara menjalankan (XAMPP)
1. Salin folder `digitalsign` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin, pilih tab **Import**, pilih `database.sql`.
4. Buka http://localhost/digitalsign, lalu **Daftar**.

Kebutuhan: PHP 8.1+, ekstensi `openssl`, `pdo_mysql`, `fileinfo`, `mbstring`; fungsi `proc_open` aktif.
Koneksi database diatur di `config/database.php`, lokasi OpenSSL di `config/app.php`.
Halaman memuat Bootstrap dari CDN, jadi perlu internet.

## Alur uji coba
1. **Manajemen Kunci**: generate key pair (ingat passphrase-nya).
2. **Upload Dokumen**: unggah PDF/TXT.
3. **Digital Signing**: masukkan passphrase, lalu unduh file `.sig`.
4. **Verifikasi**: unggah dokumen + `.sig` -> VALID.
5. Ubah satu huruf pada dokumen, verifikasi lagi -> TIDAK VALID.

## Catatan teknis
- `openssl_sign()` PHP sebelum 8.5 tidak mendukung PSS, sehingga RSA-PSS dijalankan
  lewat program OpenSSL (`proc_open` tanpa shell).
- Private key terenkripsi AES-256 dengan passphrase yang tidak disimpan di server.
- `storage/`, `config/`, `includes/`, `security/` diblokir `.htaccess` (hanya Apache).
  `php -S` mengabaikan `.htaccess`, jadi jangan dipakai selain untuk uji lokal.

## Untuk penggunaan nyata
Pakai HTTPS, pindahkan `storage/` ke luar htdocs, buat user MySQL khusus (bukan root),
dan terbitkan sertifikat (PKI) agar identitas pemilik public key bisa dibuktikan.
