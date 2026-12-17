<?php
// Bootstrap aplikasi: sesi, konfigurasi, dan proteksi halaman
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('digitalsign_sid');
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $row = query('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
        $valid = $row
            && (int) $row['session_version'] === ($_SESSION['version'] ?? 0)
            && time() - ($_SESSION['last_seen'] ?? 0) <= $row['idle_minutes'] * 60;
        if ($valid) {
            $_SESSION['last_seen'] = time();
            $user = $row;
        } else {
            $_SESSION = [];
            flash('warning', 'Sesi berakhir. Silakan masuk kembali.');
        }
    }
    return $user;
}

function require_login(): array
{
    return current_user() ?? redirect('auth/login.php');
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['version']   = (int) $user['session_version'];
    $_SESSION['last_seen'] = time();
    unset($_SESSION['csrf']);
}

function active_key(int $userId): ?array
{
    return query('SELECT * FROM user_keys WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1',
        [$userId])->fetch() ?: null;
}
