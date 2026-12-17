<?php
$workflow = workflow_status((int) $user['id']);
$sidebarSteps = [
    'upload' => ['Upload Dokumen', 'cloud-arrow-up'],
    'key_management' => ['Manajemen Kunci', 'key'],
    'signing' => ['Digital Signing', 'pen'],
    'verification' => ['Verifikasi', 'patch-check'],
];
$otherPages = [
    'history' => ['Riwayat Dokumen', 'clock-history'],
    'profile' => ['Pengaturan Akun', 'gear'],
];
?>
<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-label="Menu utama">
    <div class="sidebar-inner">
        <div class="brand">
            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
            <div><strong><?= APP_NAME ?></strong><small>Autentikasi Dokumen</small></div>
            <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas"
                    data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>
        <nav aria-label="Navigasi aplikasi">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"
                       href="<?= url('pages/dashboard.php') ?>" <?= ($active ?? '') === 'dashboard' ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Dashboard</span>
                    </a>
                </li>
            </ul>
            <p class="sidebar-heading">Alur tanda tangan</p>
            <ol class="nav flex-column workflow-nav">
                <?php foreach ($sidebarSteps as $page => [$label, $icon]):
                    $complete = $workflow['steps'][$page];
                    $isNext = !$complete && $workflow['next'] === $page;
                    $state = $complete ? 'complete' : ($isNext ? 'next' : 'pending');
                ?>
                    <li class="nav-item">
                        <a class="nav-link workflow-link workflow-<?= $state ?> <?= ($active ?? '') === $page ? 'active' : '' ?>"
                           href="<?= url("pages/$page.php") ?>" <?= ($active ?? '') === $page ? 'aria-current="page"' : '' ?>>
                            <span class="step-number" aria-hidden="true">
                                <?php if ($complete): ?><i class="bi bi-check-lg"></i><?php else: ?><?= array_search($page, array_keys($sidebarSteps), true) + 1 ?><?php endif; ?>
                            </span>
                            <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><span><?= $label ?></span>
                            <span class="visually-hidden"><?= $complete ? 'Selesai' : ($isNext ? 'Langkah berikutnya' : 'Belum dilakukan') ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
            <p class="sidebar-heading">Lainnya</p>
            <ul class="nav flex-column">
                <?php foreach ($otherPages as $page => [$label, $icon]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active ?? '') === $page ? 'active' : '' ?>"
                           href="<?= url("pages/$page.php") ?>" <?= ($active ?? '') === $page ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><span><?= $label ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="sidebar-foot">SHA-256 · RSA-PSS</div>
    </div>
</aside>
