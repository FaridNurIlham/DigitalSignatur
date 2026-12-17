<?php
require __DIR__ . '/../includes/auth.php';
if (current_user()) redirect('pages/dashboard.php');

$name = $email = '';
if (is_post()) {
    $name = trim(input('name'));
    $email = strtolower(trim(input('email')));
    $password = input('password');

    if ($name === '' || mb_strlen($name) > 100) {
        flash('danger', 'Nama wajib diisi (maksimal 100 karakter).');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        flash('danger', 'Email tidak valid.');
    } elseif (strlen($password) < 8) {
        flash('danger', 'Password minimal 8 karakter.');
    } elseif ($password !== input('password_confirm')) {
        flash('danger', 'Konfirmasi password tidak sama.');
    } elseif (query('SELECT id FROM users WHERE email = ?', [$email])->fetch()) {
        flash('danger', 'Email sudah terdaftar.');
    } else {
        query('INSERT INTO users (name, email, password_hash, created_at) VALUES (?,?,?,?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), now()]);
        flash('success', 'Akun berhasil dibuat. Silakan masuk.');
        redirect('auth/login.php');
    }
}

$title = 'Daftar';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-layout">
    <section class="auth-intro">
        <p class="eyebrow">Mulai gunakan DigitalSign</p>
        <h1>Kelola tanda tangan digital dengan mudah.</h1>
        <p>Buat akun untuk mengunggah dokumen, menandatangani, dan memverifikasi keasliannya.</p>
        <ol class="auth-steps">
            <li><span>1</span><div><strong>Upload Dokumen</strong><small>Pilih dokumen PDF atau TXT.</small></div></li>
            <li><span>2</span><div><strong>Manajemen Kunci</strong><small>Buat pasangan kunci RSA.</small></div></li>
            <li><span>3</span><div><strong>Digital Signing</strong><small>Tandatangani dengan passphrase.</small></div></li>
            <li><span>4</span><div><strong>Verifikasi</strong><small>Pastikan dokumen tetap utuh.</small></div></li>
        </ol>
    </section>
    <section class="card auth-card">
        <div class="auth-card-heading">
            <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
            <div><h2 class="h3 mb-1">Buat Akun</h2><p class="text-muted mb-0">Daftar untuk mulai menggunakan <?= APP_NAME ?>.</p></div>
        </div>
        <?php show_flash(); ?>
        <form method="post">
            <?= csrf_field() ?>
            <label class="form-label" for="name">Nama lengkap</label>
            <input class="form-control mb-3" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e($email) ?>" required>
            <label class="form-label" for="password">Password (min. 8 karakter)</label>
            <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" required>
            <label class="form-label" for="password_confirm">Ulangi password</label>
            <input class="form-control mb-4" type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            <button class="btn btn-primary w-100" type="submit">Daftar</button>
        </form>
        <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></p>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
