<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../security/key_generator.php';
$user = require_login();
$id = (int) $user['id'];

if (is_post()) {
    $action = input('action');
    if ($action === 'generate') {
        $pass = input('passphrase');
        try {
            if (!password_verify(input('password'), $user['password_hash'])) throw new RuntimeException('Password akun salah.');
            if (strlen($pass) < 8) throw new RuntimeException('Passphrase minimal 8 karakter.');
            if ($pass !== input('passphrase_confirm')) throw new RuntimeException('Konfirmasi passphrase tidak sama.');

            $pair = generate_key_pair($pass);
            $file = bin2hex(random_bytes(16)) . '.pem';
            if (file_put_contents(STORAGE_PATH . '/keys/' . $file, $pair['private']) === false) {
                throw new RuntimeException('Gagal menyimpan private key. Periksa izin folder storage.');
            }
            @chmod(STORAGE_PATH . '/keys/' . $file, 0600);

            // Kunci lama dinonaktifkan, public key-nya tetap disimpan untuk verifikasi
            db()->beginTransaction();
            query('UPDATE user_keys SET is_active = 0 WHERE user_id = ?', [$id]);
            query('INSERT INTO user_keys (user_id, public_key, private_key_file, fingerprint, bits, created_at) VALUES (?,?,?,?,?,?)',
                [$id, $pair['public'], $file, $pair['fingerprint'], $pair['bits'], now()]);
            db()->commit();
            log_activity($id, 'keygen', 'Membuat RSA key pair baru');
            flash('success', 'Key pair berhasil dibuat. Simpan passphrase Anda, karena tidak bisa dipulihkan.');
        } catch (RuntimeException $ex) {
            flash('danger', $ex->getMessage());
        }
    } elseif ($action === 'download_private') {
        $key = active_key($id);
        if ($key && password_verify(input('password'), $user['password_hash'])) {
            log_activity($id, 'key_download', 'Mengunduh private key (terenkripsi)');
            header('Content-Type: application/x-pem-file');
            header('Content-Disposition: attachment; filename="private_key_encrypted.pem"');
            readfile(STORAGE_PATH . '/keys/' . $key['private_key_file']);
            exit;
        }
        flash('danger', 'Password akun salah atau kunci belum ada.');
    }
    redirect('pages/key_management.php');
}

$key = active_key($id);
$title = 'Manajemen Kunci';
$active = 'key_management';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Buat dan kelola pasangan kunci RSA untuk melindungi tanda tangan digital Anda.</p>
</div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Kunci Publik Aktif</div>
            <div class="card-body">
                <?php if ($key): ?>
                    <p class="mb-1 small text-muted">Dibuat <?= date('d/m/Y H:i', strtotime($key['created_at'])) ?> · RSA <?= (int) $key['bits'] ?> bit</p>
                    <p class="hash">Sidik jari kunci: <?= e($key['fingerprint']) ?></p>
                    <pre class="pem" id="publicKey"><?= e($key['public_key']) ?></pre>
                    <button class="btn btn-outline-primary" type="button" data-copy="#publicKey">Salin</button>
                    <a class="btn btn-primary" href="<?= url('pages/download.php?type=public_key') ?>">Unduh Kunci Publik</a>
                <?php else: ?>
                    <p class="mb-0 text-muted">Belum ada kunci.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($key): ?>
        <div class="card">
            <div class="card-header">Unduh Kunci Privat</div>
            <div class="card-body">
                <p class="small text-muted">File tetap terenkripsi dengan passphrase. Jangan bagikan kepada siapa pun.</p>
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="download_private">
                    <div class="col-sm"><input class="form-control" type="password" name="password" placeholder="Password akun" aria-label="Password akun" required></div>
                    <div class="col-sm-auto"><button class="btn btn-outline-danger w-100" type="submit">Unduh</button></div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Buat Pasangan Kunci RSA</div>
            <div class="card-body">
                <form method="post" data-loading <?= $key ? 'data-confirm="Kunci lama akan dinonaktifkan. Lanjutkan?"' : '' ?>>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="generate">
                    <label class="form-label" for="password">Password akun</label>
                    <input class="form-control mb-2" type="password" id="password" name="password" required>
                    <label class="form-label" for="passphrase">Passphrase kunci (min. 8)</label>
                    <input class="form-control mb-2" type="password" id="passphrase" name="passphrase" minlength="8" required autocomplete="new-password">
                    <label class="form-label" for="passphrase_confirm">Ulangi passphrase</label>
                    <input class="form-control mb-3" type="password" id="passphrase_confirm" name="passphrase_confirm" minlength="8" required autocomplete="new-password">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-key"></i> Buat Kunci</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Algoritma</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item">Hash dokumen: SHA-256</li>
                <li class="list-group-item">Tanda tangan: RSA-PSS <?= RSA_BITS ?> bit</li>
                <li class="list-group-item">MGF1-SHA-256, salt 32 byte</li>
                <li class="list-group-item">Proteksi private key: AES-256-CBC dengan passphrase</li>
            </ul>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
