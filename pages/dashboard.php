<?php
require __DIR__ . '/../includes/auth.php';
$user = require_login();
$id = (int) $user['id'];

$count = fn(string $sql) => (int) query($sql, [$id])->fetchColumn();
$stats = [
    ['Total Dokumen', $count('SELECT COUNT(*) FROM documents WHERE user_id = ?'), 'file-earmark-text'],
    ['Ditandatangani', $count('SELECT COUNT(*) FROM documents WHERE user_id = ? AND signed_at IS NOT NULL'), 'pen'],
    ['Verifikasi Berhasil', $count('SELECT COUNT(*) FROM verifications WHERE user_id = ? AND is_valid = 1'), 'patch-check'],
    ['Verifikasi Gagal', $count('SELECT COUNT(*) FROM verifications WHERE user_id = ? AND is_valid = 0'), 'x-octagon'],
];
$activities = query('SELECT * FROM activity_logs WHERE user_id = ? ORDER BY id DESC LIMIT 8', [$id])->fetchAll();
$workflow = workflow_status($id);
$dashboardSteps = [
    'upload' => ['Upload Dokumen', 'cloud-arrow-up', 'pages/upload.php'],
    'key_management' => ['Manajemen Kunci', 'key', 'pages/key_management.php'],
    'signing' => ['Digital Signing', 'pen', 'pages/signing.php'],
    'verification' => ['Verifikasi', 'patch-check', 'pages/verification.php'],
];

$title = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Pantau progres dokumen dan lanjutkan proses tanda tangan digital Anda.</p>
</div>

<?php if ($workflow['next'] !== null):
    [$nextLabel, $nextIcon, $nextPath] = $dashboardSteps[$workflow['next']];
?>
    <section class="next-step card mb-4" aria-labelledby="next-step-title">
        <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center gap-3">
            <div class="next-step-icon"><i class="bi bi-<?= $nextIcon ?>" aria-hidden="true"></i></div>
            <div class="flex-grow-1">
                <p class="eyebrow mb-1">Langkah berikutnya</p>
                <h2 class="h4 mb-1" id="next-step-title"><?= e($nextLabel) ?></h2>
                <p class="mb-0 text-muted">Lanjutkan alur untuk menyelesaikan proses tanda tangan dokumen.</p>
            </div>
            <a class="btn btn-primary" href="<?= url($nextPath) ?>">Lanjutkan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </section>
<?php else: ?>
    <div class="alert alert-success" role="status">Semua langkah alur tanda tangan sudah selesai. Anda dapat memulai alur baru kapan saja.</div>
<?php endif; ?>

<section class="card mb-4" aria-labelledby="workflow-title">
    <div class="card-header" id="workflow-title">Progres tanda tangan</div>
    <ol class="list-group list-group-flush dashboard-steps">
        <?php foreach ($dashboardSteps as $page => [$label, $icon, $path]):
            $complete = $workflow['steps'][$page];
            $isNext = !$complete && $workflow['next'] === $page;
            $state = $complete ? 'complete' : ($isNext ? 'next' : 'pending');
        ?>
            <li class="list-group-item dashboard-step dashboard-step-<?= $state ?>">
                <span class="step-number" aria-hidden="true">
                    <?php if ($complete): ?><i class="bi bi-check-lg"></i><?php else: ?><?= array_search($page, array_keys($dashboardSteps), true) + 1 ?><?php endif; ?>
                </span>
                <i class="bi bi-<?= $icon ?> step-icon" aria-hidden="true"></i>
                <span class="flex-grow-1 fw-semibold"><?= e($label) ?></span>
                <span class="step-status"><?= $complete ? 'Selesai' : ($isNext ? 'Berikutnya' : 'Belum dilakukan') ?></span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= url($path) ?>"><span class="visually-hidden">Buka <?= e($label) ?></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<h2 class="section-title h4 mb-3">Ringkasan</h2>
<div class="row g-3 mb-4">
    <?php foreach ($stats as [$label, $value, $icon]): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body d-flex flex-column flex-sm-row gap-3 align-items-sm-center">
                <div class="stat-icon"><i class="bi bi-<?= $icon ?>"></i></div>
                <div><div class="stat-value"><?= $value ?></div><div class="text-muted small"><?= $label ?></div></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">Aktivitas Terbaru</div>
    <ul class="list-group list-group-flush">
        <?php foreach ($activities as $a): ?>
            <li class="list-group-item d-flex flex-wrap justify-content-between gap-2">
                <span class="text-break"><?= e($a['detail']) ?></span>
                <small class="text-muted"><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></small>
            </li>
        <?php endforeach; ?>
        <?php if (!$activities): ?><li class="list-group-item text-muted">Belum ada aktivitas.</li><?php endif; ?>
    </ul>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
