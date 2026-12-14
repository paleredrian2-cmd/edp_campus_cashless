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

define('PLATFORM_FEE_RATE', 0.0100);

/*
|--------------------------------------------------------------------------
| GET VENDOR INFO + BALANCE
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT v.vendor_id, v.business_name
    FROM vendors v WHERE v.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$vendor = $stmt->get_result()->fetch_assoc();
$stmt->close();

$vendor_id = $vendor['vendor_id'] ?? 0;

$stmt = $conn->prepare("SELECT current_balance FROM balances WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$balance = $stmt->get_result()->fetch_assoc()['current_balance'] ?? 0;
$stmt->close();

/*
|--------------------------------------------------------------------------
| HANDLE NEW CASH-OUT SUBMISSION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        $_SESSION['error'] = 'Your session token expired. Refresh the page and try again.';
        header('Location: ../cashout_requests/cashout_requests.php');
        exit();
    }
    $amount = floatval($_POST['amount'] ?? 0);

    $error = '';
    if ($amount <= 0)                { $error = 'Please enter a valid amount.'; }
    elseif ($amount > $balance)      { $error = 'Insufficient balance. Please enter an amount within your available balance.'; }
    else {
        $cashier = findAvailableCashier($conn);

        if (!$cashier) {
            $error = 'No active cashier is available right now. Please try again later.';
        } else {
            $cashier_user_id = (int) $cashier['user_id'];
            $stmt = $conn->prepare("
                INSERT INTO cashout_requests
                    (vendor_id, cashier_user_id, amount, status)
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->bind_param("iid", $vendor_id, $cashier_user_id, $amount);
            $stmt->execute();
            $stmt->close();

            logActivity($conn, $user_id,
                "Requested cash-out of â‚±{$amount} assigned to cashier {$cashier['name']}"
            );
            $_SESSION['success'] = 'Cash-out request submitted successfully.';
            header("Location: ../cashout_requests/cashout_requests.php");
            exit();
        }
    }

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../cashout_requests/cashout_requests.php");
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| REQUEST HISTORY + FILTER
|--------------------------------------------------------------------------
*/
$filter_status = $_GET['status'] ?? 'all';
$page          = max(1, intval($_GET['page'] ?? 1));
$per_page      = 15;
$offset        = ($page - 1) * $per_page;

$where  = ["c.vendor_id = ?"];
$params = [$vendor_id];
$types  = "i";

if ($filter_status !== 'all' && in_array($filter_status, ['pending', 'approved', 'rejected'])) {
    $where[]  = "c.status = ?";
    $params[] = $filter_status;
    $types   .= "s";
}

$where_sql = implode(" AND ", $where);

// Count
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM cashout_requests c WHERE {$where_sql}");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$total_rows = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
$stmt->close();
$total_pages = max(1, ceil($total_rows / $per_page));

// Data
$stmt = $conn->prepare("
    SELECT c.*, u.name AS cashier_name
    FROM cashout_requests c
    LEFT JOIN users u ON c.cashier_user_id = u.user_id
    WHERE {$where_sql}
    ORDER BY c.created_at DESC
    LIMIT ? OFFSET ?
");
$params_page = array_merge($params, [$per_page, $offset]);
$types_page  = $types . "ii";
$stmt->bind_param($types_page, ...$params_page);
$stmt->execute();
$requests = fetchAll($stmt);
$stmt->close();

// Pre-calculate fee for display on each row
foreach ($requests as &$r) {
    $r['platform_fee'] = round($r['amount'] * PLATFORM_FEE_RATE, 2);
    $r['net_amount']   = $r['amount'] - $r['platform_fee'];
}
unset($r);

/*
|--------------------------------------------------------------------------
| SUMMARY STATS
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT
        SUM(CASE WHEN status = 'pending'  THEN amount ELSE 0 END) AS pending_total,
        COUNT(CASE WHEN status = 'pending' THEN 1 END)             AS pending_count,
        SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) AS approved_gross,
        COUNT(CASE WHEN status = 'approved' THEN 1 END)            AS approved_count,
        SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) AS rejected_total,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END)            AS rejected_count
    FROM cashout_requests
    WHERE vendor_id = ?
");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$approved_fees_total = round(($stats['approved_gross'] ?? 0) * PLATFORM_FEE_RATE, 2);
$approved_net_total  = ($stats['approved_gross'] ?? 0) - $approved_fees_total;

$flash_success = $_SESSION['success'] ?? '';
$flash_error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
 
