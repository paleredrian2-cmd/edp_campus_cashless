<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'vendor') {
    header('Location: ../../auth/login/login.php');
    exit();
}

$user_name = (string) ($_SESSION['name'] ?? 'Vendor');
$user_id = (int) $_SESSION['user_id'];

// Get vendor_id
$stmt = $conn->prepare("SELECT vendor_id FROM vendors WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$vendor_id = $result->fetch_assoc()['vendor_id'] ?? 0;
$stmt->close();

// Get completed payments
$stmt = $conn->prepare("SELECT t.*, u.name as student_name, s.course, s.year_level 
                       FROM transactions t 
                       JOIN users u ON t.user_id = u.user_id 
                       JOIN students s ON u.user_id = s.user_id 
                       WHERE t.vendor_id = ? AND t.type = 'payment' AND t.status = 'completed'
                       ORDER BY t.created_at DESC LIMIT 50");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$completed = fetchAll($stmt);
$stmt->close();

// Stats
$stmt = $conn->prepare("SELECT 
    SUM(CASE WHEN status = 'completed' AND DATE(created_at) = CURDATE() THEN amount ELSE 0 END) as today_received
    FROM transactions WHERE vendor_id = ? AND type = 'payment'");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$stats = fetchOne($stmt);
$stmt->close();
?>
