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

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        jsonResponse(false, 'Your session token expired. Refresh the page and try again.');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM activity_logs WHERE log_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        jsonResponse(true, 'Log entry deleted');
    }
    exit;
}

$stats_sql = "SELECT 
    COUNT(DISTINCT CASE WHEN u.role != 'admin' THEN a.user_id END) as user_count,
    COUNT(DISTINCT CASE WHEN u.role = 'admin' THEN a.user_id END) as admin_count
FROM activity_logs a 
JOIN users u ON a.user_id = u.user_id";

$stats_result = $conn->query($stats_sql);
$activity_stats = $stats_result ? $stats_result->fetch_assoc() : ['user_count' => 0, 'admin_count' => 0];

$filter = $_GET['filter'] ?? '';
$sql = "SELECT a.*, u.name, u.role FROM activity_logs a JOIN users u ON a.user_id = u.user_id WHERE 1=1";
if ($filter === 'users') { $sql .= " AND u.role != 'admin'"; }
elseif ($filter === 'admin') { $sql .= " AND u.role = 'admin'"; }
$sql .= " ORDER BY a.created_at DESC LIMIT 100";

$result = $conn->query($sql);
$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
$result->free();
?>
 
