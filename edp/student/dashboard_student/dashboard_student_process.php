<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login/login.php");
    exit();
}
if (($_SESSION['role'] ?? '') !== 'student') {
    $dashboardPaths = [
        'admin' => '../../admin/dashboard/dashboard_admin.php',
        'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
        'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
    ];
    header('Location: ' . ($dashboardPaths[$_SESSION['role'] ?? ''] ?? '../../auth/login/login.php'));
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'];
$quickRequestToken = $_SESSION['quick_request_csrf'] ??= bin2hex(random_bytes(32));
$quickRequestFlash = $_SESSION['quick_request_flash'] ?? null;
unset($_SESSION['quick_request_flash']);

$stmt = $conn->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) {
    header('Location: ../../auth/login/login.php');
    exit();
}

$stmt = $conn->prepare("SELECT current_balance FROM balances WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$balance = $stmt->get_result()->fetch_assoc()['current_balance'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = 'payment' AND DATE(created_at) = CURDATE() AND status = 'completed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$today_spending = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = 'payment' AND created_at >= DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY) AND created_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY), INTERVAL 7 DAY) AND status = 'completed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$week_spending = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_transactions = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM cashin_requests WHERE student_id = ? AND status = 'pending' ORDER BY created_at DESC");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$pending_cashin = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) as total, COUNT(*) as count FROM cashin_requests WHERE student_id = ? AND status = 'pending'");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$pending_cashin_summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT p.*, u.name as cashier_name FROM payments p LEFT JOIN cashiers c ON p.cashier_id = c.cashier_id LEFT JOIN users u ON c.user_id = u.user_id WHERE p.student_id = ? AND p.status = 'pending' ORDER BY p.created_at DESC");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$pending_payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) as total, COUNT(*) as count FROM payments WHERE student_id = ? AND status = 'pending'");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$pending_payments_summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT t.*, v.business_name FROM transactions t LEFT JOIN vendors v ON t.vendor_id = v.vendor_id WHERE t.user_id = ? ORDER BY t.created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_txns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$vendors_result = $conn->query("SELECT vendor_id, business_name FROM vendors WHERE status = 'active' ORDER BY business_name");
$vendors = [];
while ($v = $vendors_result->fetch_assoc()) $vendors[] = $v;
$vendors_result->free();

?>
 
