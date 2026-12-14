<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'cashier') {
    header("Location: ../../auth/login/login.php");
    exit();
}

$user_name       = $_SESSION['name'];
$cashier_user_id = $_SESSION['user_id']; // KEY: filter everything by this

$requested_date = $_GET['date'] ?? date('Y-m-d');
$parsed_date = DateTime::createFromFormat('!Y-m-d', $requested_date);
$date_filter = ($parsed_date && $parsed_date->format('Y-m-d') === $requested_date)
    ? $requested_date
    : date('Y-m-d');

// Transactions recorded as processed by this cashier on the selected date.
$stmt = $conn->prepare("
    SELECT t.*, u.name as user_name, u.role, v.business_name
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN vendors v ON t.vendor_id = v.vendor_id
    WHERE DATE(t.created_at) = ?
      AND t.processed_by = ?
    ORDER BY t.created_at DESC
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$transactions = fetchAll($stmt);
$stmt->close();

// Cash-in requests assigned to THIS cashier on selected date
$stmt = $conn->prepare("
    SELECT c.*, u.name as student_name, s.course
    FROM cashin_requests c
    JOIN students s ON c.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    WHERE DATE(c.created_at) = ?
      AND c.cashier_user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$cashins = fetchAll($stmt);
$stmt->close();

// Cash-out requests assigned to THIS cashier on selected date
$stmt = $conn->prepare("
    SELECT c.*, u.name as vendor_name, v.business_name
    FROM cashout_requests c
    JOIN vendors v ON c.vendor_id = v.vendor_id
    JOIN users u ON v.user_id = u.user_id
    WHERE DATE(c.created_at) = ?
      AND c.cashier_user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$cashouts = fetchAll($stmt);
$stmt->close();

// Stats â€” only THIS cashier's numbers
$stmt = $conn->prepare("
    SELECT
        SUM(CASE WHEN cr.status = 'approved' THEN cr.amount ELSE 0 END) as total_cashin,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as cashin_count
    FROM cashin_requests cr
    WHERE DATE(cr.created_at) = ?
      AND cr.cashier_user_id = ?
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$cashin_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT
        SUM(CASE WHEN cor.status = 'approved' THEN cor.amount ELSE 0 END) as total_cashout,
        COUNT(CASE WHEN cor.status = 'approved' THEN 1 END) as cashout_count
    FROM cashout_requests cor
    WHERE DATE(cor.created_at) = ?
      AND cor.cashier_user_id = ?
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$cashout_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Payments processed by this cashier
$stmt = $conn->prepare("
    SELECT SUM(amount) as total_payment
    FROM transactions
    WHERE type = 'payment' AND DATE(created_at) = ? AND processed_by = ?
");
$stmt->bind_param("si", $date_filter, $cashier_user_id);
$stmt->execute();
$payment_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$total_count = count($transactions);
?>
 
