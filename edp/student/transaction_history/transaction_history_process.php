<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login/login.php");
    exit();
}

$user_name = $_SESSION['name'];

$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';

$sql = "SELECT t.*, v.business_name FROM transactions t LEFT JOIN vendors v ON t.vendor_id = v.vendor_id WHERE t.user_id = ?";
$params = [$_SESSION['user_id']];
$types = "i";

if ($search) {
    $sql .= " AND (t.type LIKE ? OR v.business_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $types .= "ss";
}

if ($type_filter) {
    $sql .= " AND t.type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transactions = fetchAll($stmt);
$stmt->close();

// Get summary stats
$stmt = $conn->prepare("SELECT 
    SUM(CASE WHEN type = 'cash-in' AND status = 'completed' THEN amount ELSE 0 END) as total_cashin,
    SUM(CASE WHEN type = 'payment' AND status = 'completed' THEN amount ELSE 0 END) as total_paid,
    COUNT(*) as total_count
    FROM transactions WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$summary = fetchOne($stmt);
$stmt->close();
?>
 