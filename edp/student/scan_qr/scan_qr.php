<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function scanQrResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    scanQrResponse(405, ['success' => false, 'error' => 'Invalid request method.']);
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    scanQrResponse(401, ['success' => false, 'error' => 'Please sign in as a student to scan vendor QR codes.']);
}

$rawQr = trim((string) ($_POST['token'] ?? ''));
$payload = json_decode($rawQr, true);

if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE || ($payload['type'] ?? '') !== 'vendor') {
    scanQrResponse(400, ['success' => false, 'error' => 'This is not a valid vendor QR code.']);
}

$vendorId = filter_var($payload['vendor_id'] ?? null, FILTER_VALIDATE_INT);
$qrToken = $payload['token'] ?? null;

if (!$vendorId || $vendorId < 1 || !is_string($qrToken) || $qrToken === '' || strlen($qrToken) > 128) {
    scanQrResponse(400, ['success' => false, 'error' => 'This is not a valid vendor QR code.']);
}

require_once __DIR__ . '/../../db.php';

try {
    $stmt = $conn->prepare("SELECT vendor_id, business_name FROM vendors WHERE vendor_id = ? AND qr_token = ? AND status = 'active' LIMIT 1");
    if (!$stmt) {
        scanQrResponse(500, ['success' => false, 'error' => 'Unable to verify this QR code right now.']);
    }

    $stmt->bind_param('is', $vendorId, $qrToken);
    $stmt->execute();
    $vendor = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Throwable $error) {
    scanQrResponse(500, ['success' => false, 'error' => 'Unable to verify this QR code right now.']);
}

if (!$vendor) {
    scanQrResponse(404, ['success' => false, 'error' => 'Vendor QR code not found or inactive.']);
}

scanQrResponse(200, [
    'success' => true,
    'type' => 'vendor',
    'id' => (int) $vendor['vendor_id'],
    'name' => (string) $vendor['business_name'],
]);
