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

$stmt = $conn->prepare("SELECT vendor_id, business_name FROM vendors WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$vendor    = $stmt->get_result()->fetch_assoc();
$vendor_id = $vendor['vendor_id'] ?? 0;
$stmt->close();

// Date filter inputs
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to   = $_GET['date_to']   ?? date('Y-m-d');
$status    = $_GET['status']    ?? 'all';
$search    = $_GET['search']    ?? '';
$export    = $_GET['export']    ?? '';

// Build query â€” compute fees and net values from the existing amount column
$sql = "SELECT t.*, u.name AS student_name, s.course, s.year_level, COALESCE(pe.fee_amount, 0) AS fee_amount
        FROM transactions t
        JOIN users u    ON t.user_id  = u.user_id
        JOIN students s ON u.user_id  = s.user_id
        LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
        WHERE t.vendor_id = ? AND t.type = 'payment'
          AND DATE(t.created_at) BETWEEN ? AND ?";
$params = [$vendor_id, $date_from, $date_to];
$types  = "iss";

if ($status !== 'all') {
    $sql     .= " AND t.status = ?";
    $params[] = $status;
    $types   .= "s";
}
if ($search) {
    $sql     .= " AND (u.name LIKE ? OR s.course LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $types   .= "ss";
}
$sql .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$payments = fetchAll($stmt);
$stmt->close();

foreach ($payments as &$p) {
    $gross = (float) ($p['amount'] ?? 0);
    $p['platform_fee'] = $p['status'] === 'completed' ? (float) ($p['fee_amount'] ?? 0) : 0;
    $p['net_amount'] = $p['status'] === 'completed' ? round($gross - $p['platform_fee'], 2) : $gross;
}
unset($p);

// Summary stats â€” gross, fees, net
$stmt = $conn->prepare("
    SELECT
        SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END) AS gross_received,
        SUM(CASE WHEN t.status = 'completed' THEN COALESCE(pe.fee_amount, 0) ELSE 0 END) AS total_fees,
        SUM(CASE WHEN t.status = 'completed' THEN t.amount - COALESCE(pe.fee_amount, 0) ELSE 0 END) AS net_received,
        SUM(CASE WHEN t.status = 'pending' THEN t.amount ELSE 0 END) AS pending_amount,
        COUNT(*) AS total_count,
        COUNT(DISTINCT t.user_id) AS unique_students
    FROM transactions t
    LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
    WHERE t.vendor_id = ? AND t.type = 'payment'
      AND DATE(t.created_at) BETWEEN ? AND ?
");
$stmt->bind_param("iss", $vendor_id, $date_from, $date_to);
$stmt->execute();
$stats = fetchOne($stmt);
$stmt->close();

// â”€â”€ CSV export â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
if ($export === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="vendor_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Student', 'Course', 'Year', 'Amount Paid (PHP)', 'Historical Payment Fee (PHP)', 'Credited to Wallet (PHP)', 'Status', 'Date']);
    foreach ($payments as $p) {
        fputcsv($out, [
            $p['transaction_id'],
            $p['student_name'],
            $p['course'],
            $p['year_level'],
            number_format($p['amount'],       2),
            number_format($p['platform_fee'], 2),
            number_format($p['net_amount'],   2),
            ucfirst($p['status']),
            date('M d, Y h:i A', strtotime($p['created_at'])),
        ]);
    }
    // Totals row
    fputcsv($out, []);
    fputcsv($out, ['', '', '', 'TOTALS',
        number_format($stats['gross_received'] ?? 0, 2),
        number_format($stats['total_fees']     ?? 0, 2),
        number_format($stats['net_received']   ?? 0, 2),
        '', ''
    ]);
    fclose($out);
    exit();
}

$print_mode = ($export === 'pdf');
?>
 
