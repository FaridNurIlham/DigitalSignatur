<?php
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    // Mendukung instalasi di root maupun subfolder (mis. /digitalsign)
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(pages|auth)$#', '', $dir);
    return rtrim($dir, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function show_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">' . e($message)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function is_post(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid atau file terlalu besar. Kembali lalu muat ulang halaman.');
    }
    return true;
}

// Ambil input teks (menolak array agar tidak error)
function input(string $name): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? $v : '';
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function workflow_status(int $userId): array
{
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];

    $row = query(
        'SELECT
            EXISTS(SELECT 1 FROM documents WHERE user_id = ?) AS has_document,
            EXISTS(SELECT 1 FROM user_keys WHERE user_id = ? AND is_active = 1) AS has_active_key,
            EXISTS(SELECT 1 FROM documents WHERE user_id = ? AND signed_at IS NOT NULL) AS has_signed_document,
            EXISTS(SELECT 1 FROM verifications WHERE user_id = ?) AS has_verification',
        [$userId, $userId, $userId, $userId]
    )->fetch();

    $steps = [
        'upload' => (bool) $row['has_document'],
        'key_management' => (bool) $row['has_active_key'],
        'signing' => (bool) $row['has_signed_document'],
        'verification' => (bool) $row['has_verification'],
    ];
    $next = null;
    foreach ($steps as $step => $complete) {
        if (!$complete) {
            $next = $step;
            break;
        }
    }

    return $cache[$userId] = ['steps' => $steps, 'next' => $next];
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function log_activity(int $userId, string $action, string $detail): void
{
    query('INSERT INTO activity_logs (user_id, action, detail, created_at) VALUES (?,?,?,?)',
        [$userId, $action, mb_substr($detail, 0, 255), now()]);
}

function format_size(int $bytes): string
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

/** Validasi file upload PDF/TXT. Mengembalikan data file atau melempar RuntimeException. */
function validate_upload(?array $f): array
{
    if (!$f || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Pilih file terlebih dahulu.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gagal. Periksa ukuran file.');
    if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('File upload tidak sah.');
    $size = filesize($f['tmp_name']);
    if ($size === 0) throw new RuntimeException('File kosong.');
    if ($size > MAX_FILE_SIZE) throw new RuntimeException('Ukuran file maksimal ' . format_size(MAX_FILE_SIZE) . '.');

    $name = basename(str_replace('\\', '/', $f['name']));
    $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', $name), -200);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';

    if ($ext === 'pdf') {
        if ($mime !== 'application/pdf' || file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            throw new RuntimeException('Isi file bukan PDF yang valid.');
        }
    } elseif ($ext === 'txt') {
        if (str_contains(file_get_contents($f['tmp_name']), "\0")) {
            throw new RuntimeException('File TXT berisi data biner.');
        }
        $mime = 'text/plain';
    } else {
        throw new RuntimeException('Hanya file PDF atau TXT yang diizinkan.');
    }

    return ['tmp' => $f['tmp_name'], 'name' => $name, 'ext' => $ext, 'mime' => $mime, 'size' => $size];
}
