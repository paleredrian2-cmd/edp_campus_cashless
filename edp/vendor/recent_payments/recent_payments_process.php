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
$user_id   = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| GET VENDOR INFO
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT v.vendor_id, v.business_name
    FROM vendors v
    WHERE v.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$vendor = $stmt->get_result()->fetch_assoc();
$stmt->close();

$vendor_id = $vendor['vendor_id'] ?? 0;

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$filter_status    = $_GET['status']     ?? 'all';
$filter_date_from = $_GET['date_from']  ?? '';
$filter_date_to   = $_GET['date_to']    ?? '';
$search           = trim($_GET['search'] ?? '');
$page             = max(1, intval($_GET['page'] ?? 1));
$per_page         = 20;
$offset           = ($page - 1) * $per_page;

/*
|--------------------------------------------------------------------------
| BUILD QUERY
|--------------------------------------------------------------------------
*/
$where  = ["t.vendor_id = ?", "t.type = 'payment'"];
$params = [$vendor_id];
$types  = "i";

if ($filter_status !== 'all' && in_array($filter_status, ['completed', 'pending', 'failed'])) {
    $where[]  = "t.status = ?";
    $params[] = $filter_status;
    $types   .= "s";
}
if ($filter_date_from) {
    $where[]  = "DATE(t.created_at) >= ?";
    $params[] = $filter_date_from;
    $types   .= "s";
}
if ($filter_date_to) {
    $where[]  = "DATE(t.created_at) <= ?";
    $params[] = $filter_date_to;
    $types   .= "s";
}
if ($search) {
    $where[]  = "u.name LIKE ?";
    $params[] = "%{$search}%";
    $types   .= "s";
}

$where_sql = implode(" AND ", $where);

/*
|--------------------------------------------------------------------------
| TOTAL COUNT FOR PAGINATION
|--------------------------------------------------------------------------
*/
$count_sql = "
    SELECT COUNT(*) AS cnt
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    WHERE {$where_sql}
";
$stmt = $conn->prepare($count_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$total_rows = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
$stmt->close();

$total_pages = max(1, ceil($total_rows / $per_page));

/*
|--------------------------------------------------------------------------
| PAGINATED TRANSACTIONS
|--------------------------------------------------------------------------
*/
$data_sql = "
    SELECT t.*, u.name AS student_name, COALESCE(pe.fee_amount, 0) AS fee_amount
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
    WHERE {$where_sql}
    ORDER BY t.created_at DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($data_sql);
$params_page  = array_merge($params, [$per_page, $offset]);
$types_page   = $types . "ii";
$stmt->bind_param($types_page, ...$params_page);
$stmt->execute();
$transactions = fetchAll($stmt);
$stmt->close();

foreach ($transactions as &$t) {
    $gross = (float) ($t['amount'] ?? 0);
    $t['platform_fee'] = $t['status'] === 'completed' ? (float) ($t['fee_amount'] ?? 0) : 0;
    $t['net_amount'] = $t['status'] === 'completed' ? round($gross - $t['platform_fee'], 2) : $gross;
}
unset($t);

/*
|--------------------------------------------------------------------------
| SUMMARY STATS FOR CURRENT FILTER RESULT (all pages)
|--------------------------------------------------------------------------
*/
$summary_sql = "
    SELECT
        COUNT(CASE WHEN t.status = 'completed' THEN 1 END) AS completed_count,
        SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END) AS gross_total,
        SUM(CASE WHEN t.status = 'completed' THEN COALESCE(pe.fee_amount, 0) ELSE 0 END) AS fee_total,
        SUM(CASE WHEN t.status = 'completed' THEN t.amount - COALESCE(pe.fee_amount, 0) ELSE 0 END) AS net_total,
        COUNT(CASE WHEN t.status = 'pending'   THEN 1 END)                         AS pending_count,
        COUNT(CASE WHEN t.status = 'failed'    THEN 1 END)                         AS failed_count
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
    WHERE {$where_sql}
";
$stmt = $conn->prepare($summary_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
 
