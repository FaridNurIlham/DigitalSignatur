<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../security/hash.php';
require __DIR__ . '/../security/verifier.php';
$user = require_login();

$result = null;
if (is_post()) {
    try {
        $f = validate_upload($_FILES['document'] ?? null);

        // Signature: dari file .sig atau teks yang ditempel
        $text = input('signature');
        $sigFile = $_FILES['signature_file'] ?? null;
        if ($sigFile && $sigFile['error'] === UPLOAD_ERR_OK && is_uploaded_file($sigFile['tmp_name'])) {
            $text = file_get_contents($sigFile['tmp_name'], false, null, 0, 8192);
        }
        $signature = base64_decode(preg_replace('/\s+/', '', $text), true);
        if ($signature === false || strlen($signature) < 256 || strlen($signature) > 1024) {
            throw new RuntimeException('Tanda tangan kosong atau formatnya bukan Base64 yang benar.');
        }

        // Catatan tanda tangan di sistem (jika ada)
        $record = query('SELECT d.id, d.signed_at, d.key_id FROM documents d WHERE d.signature_hash = ?',
            [hash('sha256', $signature)])->fetch() ?: null;

        $keyId = (int) input('key_id') ?: (int) ($record['key_id'] ?? 0);
        if (!$keyId) {
            throw new RuntimeException('Tanda tangan tidak dikenali. Pilih penanda tangan secara manual.');
        }
        $key = query('SELECT k.*, u.name, u.email FROM user_keys k JOIN users u ON u.id = k.user_id WHERE k.id = ?',
            [$keyId])->fetch();
        if (!$key) throw new RuntimeException('Kunci publik tidak ditemukan.');

        $valid = verify_document($f['tmp'], $signature, $key['public_key']);
        $hash = sha256_file_hex($f['tmp']);

        query('INSERT INTO verifications (user_id, document_id, file_name, sha256, is_valid, created_at) VALUES (?,?,?,?,?,?)',
            [$user['id'], $record['id'] ?? null, $f['name'], $hash, $valid ? 1 : 0, now()]);
        log_activity((int) $user['id'], 'verify', 'Verifikasi ' . ($valid ? 'VALID' : 'TIDAK VALID') . ': ' . $f['name']);

        $result = compact('valid', 'hash', 'key', 'record') + ['name' => $f['name']];
    } catch (RuntimeException $ex) {
        flash('danger', $ex->getMessage());
    }
}

$keys = query('SELECT k.id, k.fingerprint, k.is_active, u.name, u.email FROM user_keys k
               JOIN users u ON u.id = k.user_id ORDER BY u.name, k.id DESC')->fetchAll();

$title = 'Verifikasi Dokumen';
$active = 'verification';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Periksa keaslian dokumen dengan mencocokkan file dan tanda tangan Base64.</p>
</div>
<?php if ($result): ?>
<section class="verification-result verification-result-<?= $result['valid'] ? 'valid' : 'invalid' ?> alert alert-<?= $result['valid'] ? 'success' : 'danger' ?>" role="status" aria-labelledby="verification-result-title">
    <h2 class="h4 alert-heading">
        <i class="bi bi-<?= $result['valid'] ? 'patch-check-fill' : 'x-octagon-fill' ?>"></i>
        <span id="verification-result-title"><?= $result['valid'] ? 'VALID' : 'TIDAK VALID' ?></span>
    </h2>
    <p><?= $result['valid']
        ? 'Dokumen utuh dan ditandatangani dengan private key pasangan public key di bawah ini.'
        : 'Dokumen sudah berubah, tanda tangan salah, atau kunci publik bukan milik penanda tangan.' ?></p>
    <hr>
    <dl class="row mb-0">
        <dt class="col-sm-3">File</dt><dd class="col-sm-9 text-break"><?= e($result['name']) ?></dd>
        <dt class="col-sm-3">SHA-256</dt><dd class="col-sm-9 hash"><?= e($result['hash']) ?></dd>
        <dt class="col-sm-3"><?= $result['valid'] ? 'Penanda tangan' : 'Kunci yang diuji' ?></dt>
        <dd class="col-sm-9"><?= e($result['key']['name']) ?> (<?= e($result['key']['email']) ?>)</dd>
        <dt class="col-sm-3">Sidik jari kunci</dt><dd class="col-sm-9 hash"><?= e($result['key']['fingerprint']) ?></dd>
        <?php if ($result['valid'] && $result['record']): ?>
            <dt class="col-sm-3">Waktu tanda tangan</dt>
            <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($result['record']['signed_at'])) ?> WIB</dd>
        <?php endif; ?>
    </dl>
</section>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="post" enctype="multipart/form-data" data-loading>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-6">
                <p class="form-label fw-semibold">1. Dokumen</p>
                <label class="dropzone" data-preview="preview">
                    <i class="bi bi-file-earmark-check"></i>
                    <span class="d-block text-muted small my-2">PDF atau TXT</span>
                    <input class="form-control" type="file" name="document" accept=".pdf,.txt" required>
                </label>
                <div class="d-none small mt-2" id="preview">
                    <div class="text-break"><strong data-info="name"></strong> · <span data-info="size"></span> · <span data-info="type"></span></div>
                    <div class="hash" data-info="hash"></div>
                </div>
            </div>
            <div class="col-lg-6">
                <label class="form-label fw-semibold" for="signature_file">2. Tanda tangan (file .sig)</label>
                <input class="form-control mb-2" type="file" id="signature_file" name="signature_file" accept=".sig,.txt">
                <label class="form-label small text-muted" for="signature">atau tempel teks Base64</label>
                <textarea class="form-control hash mb-3" id="signature" name="signature" rows="4"></textarea>
                <label class="form-label fw-semibold" for="key_id">3. Kunci publik penanda tangan</label>
                <select class="form-select" id="key_id" name="key_id">
                    <option value="">Otomatis (cari berdasarkan tanda tangan)</option>
                    <?php foreach ($keys as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= e($k['name'] . ' (' . $k['email'] . ')') ?> · <?= substr($k['fingerprint'], 0, 12) ?><?= $k['is_active'] ? '' : ' · lama' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-patch-check"></i> Verifikasi</button>
    </form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
