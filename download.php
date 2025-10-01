<?php
require_once __DIR__ . '/common.php';
require_login();
$pdo = get_db_connection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo 'Invalid request'; exit; }

$stmt = $pdo->prepare('SELECT file_name, file_path, mime_type, file_size FROM notes WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file || empty($file['file_path'])) { http_response_code(404); echo 'File not found'; exit; }

$path = __DIR__ . '/uploads/' . $file['file_path'];
if (!is_file($path)) { http_response_code(404); echo 'File missing on server'; exit; }

$mime = $file['mime_type'] ?: 'application/octet-stream';
$name = $file['file_name'] ?: basename($path);
$size = (int)($file['file_size'] ?: filesize($path));

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"','', $name) . '"');
header('Content-Length: ' . $size);
header('Cache-Control: no-store');
readfile($path);
exit;
?>


