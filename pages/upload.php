<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../security/hash.php';
$user = require_login();

if (is_post()) {
    try {
        $f = validate_upload($_FILES['document'] ?? null);
        $stored = bin2hex(random_bytes(16)) . '.' . $f['ext'];
        $target = STORAGE_PATH . '/documents/' . $stored;
        if (!move_uploaded_file($f['tmp'], $target)) throw new RuntimeException('Gagal menyimpan file.');

        query('INSERT INTO documents (user_id, original_name, stored_name, mime, size, sha256, created_at) VALUES (?,?,?,?,?,?,?)',
            [$user['id'], $f['name'], $stored, $f['mime'], $f['size'], sha256_file_hex($target), now()]);
        $docId = (int) db()->lastInsertId();
        log_activity((int) $user['id'], 'upload', 'Mengunggah dokumen: ' . $f['name']);
        flash('success', 'Dokumen berhasil diunggah.');
        redirect('pages/signing.php?id=' . $docId);
    } catch (RuntimeException $ex) {
        flash('danger', $ex->getMessage());
        redirect('pages/upload.php');
    }
}

$title = 'Upload Dokumen';
$active = 'upload';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <p>Unggah dokumen PDF atau TXT yang akan diproses dengan tanda tangan digital.</p>
</div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <form method="post" enctype="multipart/form-data" data-loading>
                <?= csrf_field() ?>
                <label class="dropzone mb-3" data-preview="preview">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span class="d-block fw-semibold mt-2">Seret file ke sini atau klik untuk memilih</span>
                    <span class="d-block text-muted small mb-3">PDF atau TXT, maksimal <?= format_size(MAX_FILE_SIZE) ?></span>
                    <input class="form-control" type="file" name="document" accept=".pdf,.txt" required>
                </label>
                <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> Upload Dokumen</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card d-none" id="preview">
            <div class="card-header">Informasi Dokumen</div>
            <div class="card-body">
                <dl class="mb-0">
                    <dt>Nama file</dt><dd class="text-break" data-info="name"></dd>
                    <dt>Ukuran</dt><dd data-info="size"></dd>
                    <dt>Tipe</dt><dd data-info="type"></dd>
                    <dt>SHA-256</dt><dd class="hash mb-0" data-info="hash"></dd>
                </dl>
                <div class="alert alert-warning small mt-3 mb-0">File belum tersimpan. Klik tombol <strong>Upload Dokumen</strong>.</div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
