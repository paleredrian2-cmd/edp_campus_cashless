<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login/login.php");
    exit();
}

if ($_SESSION['role'] !== 'cashier') {
    $role = $_SESSION['role'];
    $dashboardPaths = [
        'admin' => '../../admin/dashboard/dashboard_admin.php',
        'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
        'student' => '../../student/dashboard_student/dashboard_student.php',
        'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
    ];
    header('Location: ' . ($dashboardPaths[$role] ?? '../../auth/login/login.php'));
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Get cashier_id for this session user (needed for payments table)
$stmt = $conn->prepare("SELECT cashier_id FROM cashiers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cashier_id = $stmt->get_result()->fetch_assoc()['cashier_id'] ?? 0;
$stmt->close();

// Total cash-in approved by THIS cashier today
$stmt = $conn->prepare("
    SELECT SUM(amount) as total FROM cashin_requests
    WHERE status = 'approved'
      AND cashier_user_id = ?
      AND DATE(created_at) = CURDATE()
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats['cashin_today'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Pending cash-in requests are shared by all cashiers.
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM cashin_requests
    WHERE status = 'pending'
");
$stmt->execute();
$stats['pending_cashin'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Pending cash-out requests are shared by all cashiers.
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM cashout_requests
    WHERE status = 'pending'
");
$stmt->execute();
$stats['pending_cashout'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Pending payment approvals are shared by all cashiers.
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM payments
    WHERE status = 'pending'
");
$stmt->execute();
$stats['pending_payments'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();
?>
