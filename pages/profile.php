<?php
require __DIR__ . '/../includes/auth.php';
$user = require_login();
$id = (int) $user['id'];

if (is_post()) {
    $action = input('action');
    if ($action === 'profile') {
        $name = trim(input('name'));
        if ($name === '' || mb_strlen($name) > 100) {
            flash('danger', 'Nama wajib diisi (maksimal 100 karakter).');
        } else {
            query('UPDATE users SET name = ? WHERE id = ?', [$name, $id]);
            log_activity($id, 'profile', 'Memperbarui profil');
            flash('success', 'Profil diperbarui.');
        }
    } elseif ($action === 'password') {
        $new = input('new_password');
        if (!password_verify(input('current_password'), $user['password_hash'])) {
            flash('danger', 'Password lama salah.');
        } elseif (strlen($new) < 8 || $new !== input('confirm_password')) {
            flash('danger', 'Password baru minimal 8 karakter dan konfirmasinya harus sama.');
        } else {
            // session_version naik: sesi di perangkat lain otomatis keluar
            query('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?',
                [password_hash($new, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);
            $_SESSION['version'] = (int) $user['session_version'] + 1;
            log_activity($id, 'password', 'Mengubah password');
            flash('success', 'Password diubah.');
        }
    } elseif ($action === 'security') {
        $minutes = (int) input('idle_minutes');
        if (in_array($minutes, [15, 30, 60], true)) {
            query('UPDATE users SET idle_minutes = ? WHERE id = ?', [$minutes, $id]);
            flash('success', 'Pengaturan keamanan disimpan.');
        }
    }
    redirect('pages/profile.php');
}

$title = 'Pengaturan Akun';
$active = 'profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Perbarui informasi profil, password, dan pengaturan keamanan akun.</p>
</div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">Profil Pengguna</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                    <label class="form-label" for="name">Nama</label>
                    <input class="form-control mb-2" id="name" name="name" value="<?= e($user['name']) ?>" maxlength="100" required>
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control mb-3" id="email" value="<?= e($user['email']) ?>" disabled>
                    <button class="btn btn-primary" type="submit">Simpan</button>
                </form>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header">Pengaturan Keamanan</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="security">
                    <label class="form-label" for="idle">Keluar otomatis jika tidak aktif</label>
                    <select class="form-select mb-3" id="idle" name="idle_minutes">
                        <?php foreach ([15, 30, 60] as $m): ?>
                            <option value="<?= $m ?>" <?= (int) $user['idle_minutes'] === $m ? 'selected' : '' ?>><?= $m ?> menit</option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary" type="submit">Simpan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">Ubah Password</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <label class="form-label" for="current">Password lama</label>
                    <input class="form-control mb-2" type="password" id="current" name="current_password" required>
                    <label class="form-label" for="new">Password baru</label>
                    <input class="form-control mb-2" type="password" id="new" name="new_password" minlength="8" required>
                    <label class="form-label" for="confirm">Ulangi password baru</label>
                    <input class="form-control mb-3" type="password" id="confirm" name="confirm_password" minlength="8" required>
                    <button class="btn btn-primary" type="submit">Ubah Password</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= url('auth/logout.php') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
