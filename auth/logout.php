<?php
require __DIR__ . '/../includes/auth.php';
if (is_post()) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'Anda sudah keluar.');
}
redirect('auth/login.php');
