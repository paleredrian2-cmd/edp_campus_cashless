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

// â”€â”€ Core transaction stats â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT
        SUM(CASE WHEN type = 'payment'  THEN amount ELSE 0 END) as revenue,
        SUM(CASE WHEN type = 'cash-in'  THEN amount ELSE 0 END) as cashin,
        SUM(CASE WHEN type = 'cash-out' THEN amount ELSE 0 END) as cashout,
        COUNT(*) as total_transactions
    FROM transactions WHERE status = 'completed'
");
$report_stats = $result->fetch_assoc();
$result->free();

// â”€â”€ Platform earnings â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT
        COALESCE(SUM(fee_amount), 0)                                         AS total_fees_all_time,
        COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN fee_amount ELSE 0 END), 0) AS fees_today,
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY) AND created_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY), INTERVAL 7 DAY) THEN fee_amount ELSE 0 END), 0) AS fees_this_week,
        COALESCE(SUM(CASE WHEN MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW()) THEN fee_amount ELSE 0 END), 0) AS fees_this_month,
        COUNT(*) AS total_fee_transactions
    FROM platform_earnings
");
$fee_stats = $result->fetch_assoc();
$result->free();

// â”€â”€ Monthly platform earnings (last 6 months) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(fee_amount) as total
    FROM platform_earnings
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$monthly_fees = [];
while ($row = $result->fetch_assoc()) $monthly_fees[] = $row;
$result->free();

// â”€â”€ Monthly revenue trend â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as total
    FROM transactions
    WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$monthly_revenue = [];
while ($row = $result->fetch_assoc()) $monthly_revenue[] = $row;
$result->free();

// â”€â”€ Transaction type distribution â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT type, COUNT(*) as count, SUM(amount) as total
    FROM transactions WHERE status = 'completed'
    GROUP BY type
");
$type_distribution = [];
while ($row = $result->fetch_assoc()) $type_distribution[] = $row;
$result->free();

// â”€â”€ Recent transactions â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT t.*, u.name, u.role, COALESCE(pe.fee_amount, 0) AS platform_fee
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
    ORDER BY t.created_at DESC
    LIMIT 10
");
$recent = [];
while ($row = $result->fetch_assoc()) {
    $row['platform_fee'] = $row['status'] === 'completed' ? (float) $row['platform_fee'] : 0.0;
    $row['net_amount'] = $row['status'] === 'completed'
        ? round((float) $row['amount'] - $row['platform_fee'], 2)
        : 0.0;
    $recent[] = $row;
}
$result->free();

// â”€â”€ Recent platform earnings â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$result = $conn->query("
    SELECT pe.*, t.type AS txn_type, t.amount AS txn_amount, u.name AS user_name
    FROM platform_earnings pe
    JOIN transactions t ON pe.transaction_id = t.transaction_id
    JOIN users u ON t.user_id = u.user_id
    ORDER BY pe.created_at DESC
    LIMIT 8
");
$recent_fees = [];
while ($row = $result->fetch_assoc()) $recent_fees[] = $row;
$result->free();
?>
 
