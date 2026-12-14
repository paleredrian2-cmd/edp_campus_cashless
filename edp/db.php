<?php

date_default_timezone_set('Asia/Manila');

/* XAMPP MySQL database connection settings. */
$dbHost = getenv('EDP_DB_HOST') ?: 'localhost';
$dbName = getenv('EDP_DB_NAME') ?: 'campus_cashless';
$dbUser = getenv('EDP_DB_USER') ?: '';
$dbPassword = getenv('EDP_DB_PASSWORD') ?: '';

if ($dbUser === '' || $dbPassword === '') {
    error_log('Database configuration is missing EDP_DB_USER or EDP_DB_PASSWORD.');
    http_response_code(500);
    exit('Database connection failed. Please try again later.');
}

$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed. Please try again later.');
}

if (!$conn->set_charset('utf8mb4')) {
    error_log('Database character set setup failed: ' . $conn->error);
    http_response_code(500);
    exit('Database connection failed. Please try again later.');
}

function isAjax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }

    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['_csrf_token'];
}

function csrfRequestIsValid(): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    if (session_status() !== PHP_SESSION_ACTIVE || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    // Requests may include both forms. Validate either independently so a
    // stale or stripped custom header cannot override a valid form token.
    $requestTokens = [
        $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null,
        $_POST['csrf_token'] ?? null,
    ];
    foreach ($requestTokens as $requestToken) {
        if (is_string($requestToken) && $requestToken !== '' && hash_equals($sessionToken, $requestToken)) {
            return true;
        }
    }

    error_log(sprintf(
        'CSRF validation failed: session_active=%d session_token_present=%d header_present=%d header_matches=%d post_present=%d post_matches=%d',
        session_status() === PHP_SESSION_ACTIVE ? 1 : 0,
        $sessionToken !== '' ? 1 : 0,
        is_string($requestTokens[0]) && $requestTokens[0] !== '' ? 1 : 0,
        is_string($requestTokens[0]) && $requestTokens[0] !== '' && hash_equals($sessionToken, $requestTokens[0]) ? 1 : 0,
        is_string($requestTokens[1]) && $requestTokens[1] !== '' ? 1 : 0,
        is_string($requestTokens[1]) && $requestTokens[1] !== '' && hash_equals($sessionToken, $requestTokens[1]) ? 1 : 0
    ));

    return false;
}

function jsonResponse(bool $success, string $message, array $data = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ]);
    exit();
}

function fetchOne(mysqli_stmt $stmt): ?array
{
    $result = $stmt->get_result();
    if (!$result) {
        return null;
    }

    $row = $result->fetch_assoc();
    $result->free();
    return $row;
}

function fetchAll(mysqli_stmt $stmt): array
{
    $result = $stmt->get_result();
    if (!$result) {
        return [];
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    return $rows;
}

function findAvailableCashier(mysqli $conn): ?array
{
    $stmt = $conn->prepare("SELECT c.cashier_id, c.user_id, u.name
        FROM cashiers c
        JOIN users u ON u.user_id = c.user_id AND u.status = 'active'
        LEFT JOIN (
            SELECT cashier_id, COUNT(*) AS pending_count
            FROM payments
            WHERE status = 'pending'
            GROUP BY cashier_id
        ) payment_load ON payment_load.cashier_id = c.cashier_id
        LEFT JOIN (
            SELECT cashier_user_id, COUNT(*) AS pending_count
            FROM cashin_requests
            WHERE status = 'pending'
            GROUP BY cashier_user_id
        ) cashin_load ON cashin_load.cashier_user_id = c.user_id
        LEFT JOIN (
            SELECT cashier_user_id, COUNT(*) AS pending_count
            FROM cashout_requests
            WHERE status = 'pending'
            GROUP BY cashier_user_id
        ) cashout_load ON cashout_load.cashier_user_id = c.user_id
        ORDER BY COALESCE(payment_load.pending_count, 0)
            + COALESCE(cashin_load.pending_count, 0)
            + COALESCE(cashout_load.pending_count, 0) ASC,
            c.cashier_id ASC
        LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->execute();
    $cashier = fetchOne($stmt);
    $stmt->close();
    return $cashier;
}

function logActivity(mysqli $conn, int $userId, string $action): void
{
    $stmt = $conn->prepare('INSERT INTO activity_logs (user_id, action) VALUES (?, ?)');
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('is', $userId, $action);
    $stmt->execute();
    $stmt->close();
}

function generateTempPassword(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789abcdefghijkmnopqrstuvwxyz';
    $max = strlen($chars) - 1;
    $password = '';

    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }

    return $password;
}

function sendEmail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: campuscashless0@gmail.com',
    ];

    return mail($to, $subject, $body, implode("\r\n", $headers));
}

if (!function_exists('buildDocUrl')) {
    function buildDocUrl(string $storedPath, string $baseUrl): string
    {
        if ($storedPath === '') {
            return '';
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($storedPath, '/');
    }
}
