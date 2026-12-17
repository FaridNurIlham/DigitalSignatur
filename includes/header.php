<?php
// Variabel yang dipakai: $title (judul), $active (menu aktif)
$user = current_user();
$cssPath = __DIR__ . '/../assets/css/style.css';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '') ?> · <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&family=Source+Serif+4:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>?v=<?= filemtime($cssPath) ?>" rel="stylesheet">
</head>
<body class="<?= $user ? 'app-body' : 'auth-body' ?>">
<?php if ($user): ?>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="app-main">
    <nav class="app-navbar">
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu"><i class="bi bi-list"></i></button>
        <h1 class="h5 mb-0 text-truncate"><?= e($title ?? '') ?></h1>
        <a class="ms-auto d-flex align-items-center gap-2 text-decoration-none" href="<?= url('pages/profile.php') ?>">
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <span class="d-none d-sm-inline fw-semibold"><?= e($user['name']) ?></span>
        </a>
    </nav>
    <main class="container-fluid p-3 p-md-4">
        <?php show_flash(); ?>
<?php else: ?>
<main class="auth-wrap">
<?php endif; ?>
