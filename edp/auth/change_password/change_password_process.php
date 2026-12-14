<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit();
}
if ((int) ($_SESSION['first_login'] ?? 0) !== 1 || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: change_password.php');
    exit();
}

$csrf = (string) ($_SESSION['change_password_csrf'] ?? '');
$postedCsrf = (string) ($_POST['csrf_token'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

if ($csrf === '' || !hash_equals($csrf, $postedCsrf)) {
    header('Location: change_password.php?error=invalid');
    exit();
}
$passwordIsStrong = strlen($newPassword) >= 8
    && preg_match('/[a-z]/', $newPassword) === 1
    && preg_match('/[A-Z]/', $newPassword) === 1
    && preg_match('/[0-9]/', $newPassword) === 1
    && preg_match('/[^A-Za-z0-9]/', $newPassword) === 1;

if (!$passwordIsStrong) {
    header('Location: change_password.php?error=weak');
    exit();
}
if (!hash_equals($newPassword, $confirmPassword)) {
    header('Location: change_password.php?error=mismatch');
    exit();
}

$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare('UPDATE users SET password = ?, temp_password = NULL, first_login = 0 WHERE user_id = ? AND first_login = 1');
$stmt->bind_param('si', $passwordHash, $userId);
$stmt->execute();
$updated = $stmt->affected_rows === 1;
$stmt->close();

if (!$updated) {
    header('Location: change_password.php?error=invalid');
    exit();
}

$_SESSION['first_login'] = 0;
unset($_SESSION['change_password_csrf']);
logActivity($conn, $userId, 'Set password after first login');

$dashboardPaths = [
    'admin' => '../../admin/dashboard/dashboard_admin.php',
    'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
    'student' => '../../student/dashboard_student/dashboard_student.php',
    'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
];
header('Location: ' . ($dashboardPaths[$_SESSION['role'] ?? ''] ?? '../login/login.php'));
exit();
