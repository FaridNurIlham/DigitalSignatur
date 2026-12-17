<?php
// Satu-satunya pintu unduhan file dari storage (wajib login dan cek pemilik)
require __DIR__ . '/../includes/auth.php';
$user = require_login();
$type = $_GET['type'] ?? '';

function send(string $content, string $name, string $mime): never
{
    header('Content-Type: ' . $mime);
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name));
    header('Content-Length: ' . strlen($content));
    echo $content;
    exit;
}

if ($type === 'public_key' && ($key = active_key((int) $user['id']))) {
    send($key['public_key'], 'public_key.pem', 'application/x-pem-file');
}

$doc = query('SELECT * FROM documents WHERE id = ? AND user_id = ?', [(int) ($_GET['id'] ?? 0), $user['id']])->fetch();
if ($doc && $type === 'signature' && $doc['signature']) {
    send($doc['signature'], $doc['original_name'] . '.sig', 'text/plain');
}
if ($doc && $type === 'document' && is_file($path = STORAGE_PATH . '/documents/' . $doc['stored_name'])) {
    send(file_get_contents($path), $doc['original_name'], $doc['mime']);
}

http_response_code(404);
exit('File tidak ditemukan.');
