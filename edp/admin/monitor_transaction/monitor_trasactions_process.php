<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login/login.php");
    exit();
}
$user_name = $_SESSION['name'];

$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = CURDATE()");
$stats['today'] = $result->fetch_assoc()['count'];
$result->free();

$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE type = 'cash-in'");
$stats['cashin'] = $result->fetch_assoc()['count'];
$result->free();

$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE type = 'cash-out'");
$stats['cashout'] = $result->fetch_assoc()['count'];
$result->free();

$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'pending'");
$stats['pending'] = $result->fetch_assoc()['count'];
$result->free();

$search = $_GET['search'] ?? '';
$sql = "SELECT t.*, u.name as user_name FROM transactions t JOIN users u ON t.user_id = u.user_id WHERE 1=1";
$params = [];
$types = "";
if ($search) { $sql .= " AND (u.name LIKE ? OR t.type LIKE ?)"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; $types .= "ss"; }
$sql .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = fetchAll($stmt);
$stmt->close();
?>
 