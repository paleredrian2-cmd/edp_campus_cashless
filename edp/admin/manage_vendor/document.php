<?php
require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
require_once dirname(__DIR__, 2) . '/db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Forbidden');
}

$vendorId = filter_input(INPUT_GET, 'vendor_id', FILTER_VALIDATE_INT);
if (!$vendorId || $vendorId < 1) {
    http_response_code(404);
    exit('Document not found');
}

$stmt = $conn->prepare('SELECT verification_doc FROM vendors WHERE vendor_id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    exit('Unable to load document');
}
$stmt->bind_param('i', $vendorId);
$stmt->execute();
$vendor = fetchOne($stmt);
$stmt->close();

$relativePath = str_replace('\\', '/', (string) ($vendor['verification_doc'] ?? ''));
if (!preg_match('#^uploads/vendor_(?:documents|docs)/[A-Za-z0-9._-]+\.(?:pdf|png|jpe?g)$#i', $relativePath)) {
    http_response_code(404);
    exit('Document not found');
}

$projectRoot = realpath(dirname(__DIR__, 2));
$uploadsRoot = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads');
$filePath = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
if (!$projectRoot || !$uploadsRoot || !$filePath
    || !str_starts_with($filePath, $uploadsRoot . DIRECTORY_SEPARATOR)
    || !is_file($filePath)) {
    http_response_code(404);
    exit('Document not found');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($mime, $allowedMimes, true)) {
    http_response_code(415);
    exit('Unsupported document type');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="vendor-verification.' . strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'");
readfile($filePath);
