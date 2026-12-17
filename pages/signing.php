<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../security/hash.php';
require __DIR__ . '/../security/signer.php';
$user = require_login();
$key = active_key((int) $user['id']);

if (is_post()) {
    $docId = (int) input('document_id');
    try {
        if (!$key) throw new RuntimeException('Buat kunci RSA terlebih dahulu.');
        $doc = query('SELECT * FROM documents WHERE id = ? AND user_id = ? AND signed_at IS NULL',
            [$docId, $user['id']])->fetch();
        if (!$doc) throw new RuntimeException('Dokumen tidak ditemukan atau sudah ditandatangani.');

        $path = STORAGE_PATH . '/documents/' . $doc['stored_name'];
        if (!is_file($path) || !hash_equals($doc['sha256'], sha256_file_hex($path))) {
            throw new RuntimeException('File di server berubah atau hilang. Unggah ulang dokumen.');
        }
        $signature = sign_document($path, STORAGE_PATH . '/keys/' . $key['private_key_file'], input('passphrase'));
        $b64 = base64_encode($signature);

        file_put_contents(STORAGE_PATH . '/signatures/' . $doc['stored_name'] . '.sig', $b64);
        query('UPDATE documents SET signature = ?, signature_hash = ?, key_id = ?, signed_at = ? WHERE id = ?',
            [$b64, hash('sha256', $signature), $key['id'], now(), $doc['id']]);
        log_activity((int) $user['id'], 'sign', 'Menandatangani dokumen: ' . $doc['original_name']);
        flash('success', 'Dokumen berhasil ditandatangani.');
    } catch (RuntimeException $ex) {
        flash('danger', $ex->getMessage());
    }
    redirect('pages/signing.php?id=' . $docId);
}

$docs = query('SELECT id, original_name, signed_at FROM documents WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll();
// Tanpa pilihan: otomatis tampilkan dokumen terbaru yang belum ditandatangani
$selectedId = (int) ($_GET['id'] ?? 0);
if (!$selectedId && $docs) {
    $unsigned = array_values(array_filter($docs, fn($d) => !$d['signed_at']));
    $selectedId = (int) ($unsigned[0]['id'] ?? $docs[0]['id']);
}
$selected = query('SELECT * FROM documents WHERE id = ? AND user_id = ?', [$selectedId, $user['id']])->fetch() ?: null;

$title = 'Digital Signing';
$active = 'signing';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Pilih dokumen dan tandatangani menggunakan passphrase private key Anda.</p>
</div>
<div class="card mb-3"><div class="card-body">
    <form method="post" action="<?= url('pages/upload.php') ?>" enctype="multipart/form-data" class="row g-2 align-items-end" data-loading>
        <?= csrf_field() ?>
        <div class="col-sm">
            <label class="form-label" for="document">Upload dokumen baru (PDF/TXT)</label>
            <input class="form-control" type="file" id="document" name="document" accept=".pdf,.txt" required>
        </div>
        <div class="col-sm-auto"><button class="btn btn-primary w-100" type="submit">Upload</button></div>
    </form>
</div></div>

<div class="card mb-3"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-sm">
            <label class="form-label" for="id">Pilih dokumen</label>
            <select class="form-select" id="id" name="id" required>
                <option value="">-- pilih --</option>
                <?php foreach ($docs as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $selected && $selected['id'] == $d['id'] ? 'selected' : '' ?>>
                        <?= e($d['original_name']) ?><?= $d['signed_at'] ? ' (sudah ditandatangani)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-outline-primary w-100" type="submit">Tampilkan</button></div>
    </form>
    <?php if (!$docs): ?><p class="mt-3 mb-0">Belum ada dokumen yang tersimpan.</p><?php endif; ?>
</div></div>

<?php if ($selected): ?>
<div class="card">
    <div class="card-header text-break"><?= e($selected['original_name']) ?></div>
    <div class="card-body">
        <p class="mb-1 fw-semibold">Hash SHA-256</p>
        <p class="hash"><?= e($selected['sha256']) ?></p>

        <?php if ($selected['signed_at']): ?>
            <div class="alert alert-success">Ditandatangani pada <?= date('d/m/Y H:i', strtotime($selected['signed_at'])) ?> WIB.</div>
            <p class="mb-1 fw-semibold">Tanda tangan (Base64)</p>
            <pre class="pem" id="signature"><?= e($selected['signature']) ?></pre>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" type="button" data-copy="#signature">Salin</button>
                <a class="btn btn-primary" href="<?= url('pages/download.php?type=signature&id=' . $selected['id']) ?>">Unduh Tanda Tangan</a>
                <a class="btn btn-outline-secondary" href="<?= url('pages/download.php?type=document&id=' . $selected['id']) ?>">Unduh Dokumen</a>
            </div>
        <?php elseif (!$key): ?>
            <div class="alert alert-warning mb-0">Anda belum memiliki kunci.
                <a class="alert-link" href="<?= url('pages/key_management.php') ?>">Buat RSA Key Pair</a>.</div>
        <?php else: ?>
            <form method="post" data-loading>
                <?= csrf_field() ?>
                <input type="hidden" name="document_id" value="<?= $selected['id'] ?>">
                <label class="form-label" for="passphrase">Passphrase private key</label>
                <input class="form-control mb-3" type="password" id="passphrase" name="passphrase" required autocomplete="off">
                <button class="btn btn-primary" type="submit"><i class="bi bi-pen"></i> Tanda Tangani</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
