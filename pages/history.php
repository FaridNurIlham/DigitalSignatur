<?php
require __DIR__ . '/../includes/auth.php';
$user = require_login();

$docs = query('SELECT d.*,
        (SELECT COUNT(*) FROM verifications v WHERE v.document_id = d.id AND v.is_valid = 1) AS valid_count,
        (SELECT COUNT(*) FROM verifications v WHERE v.document_id = d.id AND v.is_valid = 0) AS invalid_count
    FROM documents d WHERE d.user_id = ? ORDER BY d.id DESC', [$user['id']])->fetchAll();

$title = 'Riwayat Dokumen';
$active = 'history';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Lihat dokumen yang pernah diunggah, status tanda tangan, dan hasil verifikasinya.</p>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Dokumen</th><th>Pemilik</th><th>Diunggah</th><th>Ditandatangani</th><th>Verifikasi</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($docs as $d): ?>
                <tr>
                    <td><div class="fw-semibold text-break"><?= e($d['original_name']) ?></div><small class="text-muted"><?= format_size((int) $d['size']) ?></small></td>
                    <td><?= e($user['name']) ?><br><small class="text-muted"><?= e($user['email']) ?></small></td>
                    <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($d['created_at'])) ?></td>
                    <td class="text-nowrap">
                        <?= $d['signed_at'] ? date('d/m/Y H:i', strtotime($d['signed_at'])) : '<span class="badge text-bg-warning">Belum</span>' ?>
                    </td>
                    <td>
                        <?php if ($d['valid_count']): ?><span class="badge text-bg-success">Valid <?= (int) $d['valid_count'] ?>×</span><?php endif; ?>
                        <?php if ($d['invalid_count']): ?><span class="badge text-bg-danger">Tidak cocok <?= (int) $d['invalid_count'] ?>×</span><?php endif; ?>
                        <?php if (!$d['valid_count'] && !$d['invalid_count']): ?><span class="badge text-bg-secondary">Belum diverifikasi</span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= url('pages/signing.php?id=' . $d['id']) ?>"><?= $d['signed_at'] ? 'Lihat detail' : 'Tanda tangani' ?></a>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('pages/download.php?type=document&id=' . $d['id']) ?>" aria-label="Unduh dokumen"><i class="bi bi-download"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$docs): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada dokumen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
