<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

function redirectOrRespond(bool $success, string $message, string $redirect): void
{
    if (isAjax()) {
        jsonResponse($success, $message, ['redirect' => $redirect]);
    }

    header("Location: {$redirect}");
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: login.php');
    exit();
}

$identifier = trim($_POST['identifier'] ?? $_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    if (isAjax()) {
        jsonResponse(false, 'Please enter your username and password.');
    }

    header('Location: login.php?error=missing_fields');
    exit();
}

if (strlen($identifier) > 255 || strlen($password) > 1024) {
    if (isAjax()) {
        jsonResponse(false, 'Invalid username or password.');
    }
    header('Location: login.php?error=invalid_credentials');
    exit();
}

$windowStart = intdiv(time(), 900) * 900;
$accountKey = hash('sha256', 'account:' . mb_strtolower($identifier, 'UTF-8'));
$ipKey = hash('sha256', 'ip:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
$attemptKeys = [$accountKey, $ipKey];
$attemptLimits = [$accountKey => 8, $ipKey => 30];
$attemptCounts = [];

if (random_int(1, 100) === 1) {
    $expiredBefore = $windowStart - 86400;
    $conn->query('DELETE FROM login_attempts WHERE window_start < ' . $expiredBefore);
}

$rateStmt = $conn->prepare('SELECT attempts FROM login_attempts WHERE attempt_key = ? AND window_start = ? LIMIT 1');
if (!$rateStmt) {
    error_log('Login rate-limit lookup failed: ' . $conn->error);
    if (isAjax()) {
        jsonResponse(false, 'Login is temporarily unavailable. Please try again later.');
    }
    header('Location: login.php?error=server_error');
    exit();
}
foreach ($attemptKeys as $key) {
    $rateStmt->bind_param('si', $key, $windowStart);
    $rateStmt->execute();
    $attemptCounts[$key] = (int) ($rateStmt->get_result()->fetch_assoc()['attempts'] ?? 0);
}
$rateStmt->close();

foreach ($attemptKeys as $key) {
    if ($attemptCounts[$key] >= $attemptLimits[$key]) {
        if (isAjax()) {
            jsonResponse(false, 'Invalid username or password. Please wait before trying again.');
        }
        header('Location: login.php?error=invalid_credentials');
        exit();
    }
}

$stmt = $conn->prepare(
    "SELECT u.user_id, u.name, u.email, u.role, u.password, u.temp_password, u.first_login
     FROM users u
     LEFT JOIN students s ON s.user_id = u.user_id
     WHERE (u.email = ? OR (u.role = 'student' AND s.student_number = ?))
       AND u.status = 'active'
     ORDER BY (u.email = ?) DESC
     LIMIT 1"
);

if (!$stmt) {
    if (isAjax()) {
        jsonResponse(false, 'Unable to process your login right now.');
    }

    exit('Unable to process your login right now.');
}

$stmt->bind_param('sss', $identifier, $identifier, $identifier);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$passwordValid = $user && (
    (!empty($user['temp_password']) && password_verify($password, $user['temp_password'])) ||
    password_verify($password, $user['password'])
);

if (!$passwordValid) {
    $failedAttempt = $conn->prepare('INSERT INTO login_attempts (attempt_key, window_start, attempts) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE attempts = attempts + 1');
    if ($failedAttempt) {
        foreach ($attemptKeys as $key) {
            $failedAttempt->bind_param('si', $key, $windowStart);
            $failedAttempt->execute();
        }
        $failedAttempt->close();
    } else {
        error_log('Login rate-limit update failed: ' . $conn->error);
    }

    if (isAjax()) {
        jsonResponse(false, 'Invalid username or password.');
    }

    header('Location: login.php?error=invalid_credentials');
    exit();
}

$clearAccountAttempts = $conn->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
if ($clearAccountAttempts) {
    $clearAccountAttempts->bind_param('s', $accountKey);
    $clearAccountAttempts->execute();
    $clearAccountAttempts->close();
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['first_login'] = $user['first_login'];

if ((int) $user['first_login'] === 1) {
    redirectOrRespond(true, 'First login - please change your password.', '../change_password/change_password.php?first=1');
}

$dashboardPaths = [
    'admin' => '../../admin/dashboard/dashboard_admin.php',
    'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
    'student' => '../../student/dashboard_student/dashboard_student.php',
    'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
];
$dashboardPath = $dashboardPaths[$user['role']] ?? '../login/login.php';

redirectOrRespond(true, 'Login successful!', $dashboardPath);
