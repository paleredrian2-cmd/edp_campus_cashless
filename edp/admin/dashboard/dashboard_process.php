<?php
require_once dirname(__DIR__, 2) . '/session_bootstrap.php';

if (empty($_SESSION['user_id']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    header('Location: ../../auth/login/login.php');
    exit();
}

require_once __DIR__ . '/../../db.php';

$adminName = $_SESSION['name'] ?? 'System Admin';
$adminInitial = strtoupper(substr(trim($adminName), 0, 1)) ?: 'S';
$today = date('F j, Y');

$platformFees = [
    'all_time' => 0.0,
    'today' => 0.0,
    'this_month' => 0.0,
];
$feeResult = $conn->query("
    SELECT
        COALESCE(SUM(fee_amount), 0) AS all_time,
        COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN fee_amount ELSE 0 END), 0) AS today,
        COALESCE(SUM(CASE WHEN MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) THEN fee_amount ELSE 0 END), 0) AS this_month
    FROM platform_earnings
");
if ($feeResult) {
    $feeTotals = $feeResult->fetch_assoc();
    if ($feeTotals) {
        $platformFees = array_merge($platformFees, array_map('floatval', $feeTotals));
    }
    $feeResult->free();
}

$metricQueries = [
    'system_balance' => "SELECT COALESCE(SUM(current_balance), 0) AS value FROM balances",
    'transactions_today' => "SELECT COUNT(*) AS value FROM transactions WHERE DATE(created_at) = CURDATE() AND status = 'completed'",
    'active_students' => "SELECT COUNT(*) AS value FROM students s JOIN users u ON u.user_id = s.user_id WHERE u.status = 'active'",
    'active_vendors' => "SELECT COUNT(*) AS value FROM vendors v JOIN users u ON u.user_id = v.user_id WHERE u.status = 'active'",
    'pending_cashin' => "SELECT COUNT(*) AS value FROM cashin_requests WHERE status = 'pending'",
    'pending_cashout' => "SELECT COUNT(*) AS value FROM cashout_requests WHERE status = 'pending'",
    'pending_payments' => "SELECT COUNT(*) AS value FROM payments WHERE status = 'pending'",
];
$metricValues = [];
foreach ($metricQueries as $key => $sql) {
    $result = $conn->query($sql);
    $row = $result ? $result->fetch_assoc() : null;
    $metricValues[$key] = (float) ($row['value'] ?? 0);
    if ($result) {
        $result->free();
    }
}

$metrics = [
    ['label' => 'System Balance', 'value' => 'P' . number_format($metricValues['system_balance'], 2), 'icon' => 'fa-wallet', 'class' => ''],
    ['label' => 'Transactions Today', 'value' => number_format($metricValues['transactions_today']), 'icon' => 'fa-arrow-right-arrow-left', 'class' => ''],
    ['label' => 'Active Students', 'value' => number_format($metricValues['active_students']), 'icon' => 'fa-user-graduate', 'class' => ''],
    ['label' => 'Active Vendors', 'value' => number_format($metricValues['active_vendors']), 'icon' => 'fa-store', 'class' => ''],
    ['label' => 'Pending Cash-In', 'value' => number_format($metricValues['pending_cashin']), 'icon' => 'fa-clock', 'class' => 'warning'],
    ['label' => 'Pending Cash-Out', 'value' => number_format($metricValues['pending_cashout']), 'icon' => 'fa-money-bill-transfer', 'class' => 'warning'],
    ['label' => 'Pending Payments', 'value' => number_format($metricValues['pending_payments']), 'icon' => 'fa-receipt', 'class' => 'warning'],
];

$dailyTransactionTotals = [];
$result = $conn->query("SELECT DATE(created_at) AS transaction_date, COUNT(*) AS total
    FROM transactions
    WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $dailyTransactionTotals[$row['transaction_date']] = (int) $row['total'];
    }
    $result->free();
}
$dailyChartLabels = [];
$dailyChartCounts = [];
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
    $chartDate = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
    $dailyChartLabels[] = date('M d', strtotime($chartDate));
    $dailyChartCounts[] = $dailyTransactionTotals[$chartDate] ?? 0;
}

$transactionTypeTotals = ['cash-in' => 0, 'payment' => 0, 'cash-out' => 0];
$result = $conn->query("SELECT type, COUNT(*) AS total FROM transactions WHERE status = 'completed' GROUP BY type");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        if (array_key_exists($row['type'], $transactionTypeTotals)) {
            $transactionTypeTotals[$row['type']] = (int) $row['total'];
        }
    }
    $result->free();
}
$typeChartLabels = ['Cash-In', 'Payment', 'Cash-Out'];
$typeChartCounts = array_values($transactionTypeTotals);
?>
