<?php
    if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
        header("Location: ../auth/login/login.php");
        exit();
    }

    $user_name = $_SESSION['name'];
    $user_id   = $_SESSION['user_id'];

    /*
    |--------------------------------------------------------------------------
    | GET VENDOR INFO
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT v.vendor_id, v.business_name, v.qr_token
        FROM vendors v
        WHERE v.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $vendor = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $vendor_id = $vendor['vendor_id'] ?? 0;
    $qr_token  = $vendor['qr_token']  ?? '';

    $qr_payload = json_encode([
        'type'      => 'vendor',
        'vendor_id' => $vendor_id,
        'token'     => $qr_token,
    ]);

    /*
    |--------------------------------------------------------------------------
    | BALANCE (already net â€” fees were deducted at payment time)
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("SELECT current_balance FROM balances WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $balance = $stmt->get_result()->fetch_assoc()['current_balance'] ?? 0;
    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | SALES SUMMARY â€” gross, net, and fees separated
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT
            SUM(CASE WHEN DATE(t.created_at) = CURDATE() AND t.status = 'completed' THEN t.amount ELSE 0 END) AS today_gross,
            SUM(CASE WHEN DATE(t.created_at) = CURDATE() AND t.status = 'completed' THEN COALESCE(pe.fee_amount, 0) ELSE 0 END) AS today_fees,
            SUM(CASE WHEN DATE(t.created_at) = CURDATE() AND t.status = 'completed' THEN t.amount - COALESCE(pe.fee_amount, 0) ELSE 0 END) AS today_net,
            COUNT(CASE WHEN DATE(t.created_at) = CURDATE() AND t.status = 'completed' THEN 1 END) AS today_count,

            SUM(CASE WHEN t.created_at >= DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY) AND t.created_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY), INTERVAL 7 DAY) AND t.status = 'completed' THEN t.amount ELSE 0 END) AS week_gross,
            SUM(CASE WHEN t.created_at >= DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY) AND t.created_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY), INTERVAL 7 DAY) AND t.status = 'completed' THEN t.amount - COALESCE(pe.fee_amount, 0) ELSE 0 END) AS week_net,
            COUNT(CASE WHEN t.created_at >= DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY) AND t.created_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL (DAYOFWEEK(CURDATE()) - 1) DAY), INTERVAL 7 DAY) AND t.status = 'completed' THEN 1 END) AS week_count,

            SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END) AS total_gross,
            SUM(CASE WHEN t.status = 'completed' THEN COALESCE(pe.fee_amount, 0) ELSE 0 END) AS total_fees,
            SUM(CASE WHEN t.status = 'completed' THEN t.amount - COALESCE(pe.fee_amount, 0) ELSE 0 END) AS total_net,
            COUNT(CASE WHEN t.status = 'completed' THEN 1 END) AS total_txn_count
        FROM transactions t
        LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
        WHERE t.vendor_id = ? AND t.type = 'payment'
    ");
    $stmt->bind_param("i", $vendor_id);
    $stmt->execute();
    $sales = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | PENDING CASH-OUT REQUESTS
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS pending_cashout_count, SUM(amount) AS pending_cashout_total
        FROM cashout_requests
        WHERE vendor_id = ? AND status = 'pending'
    ");
    $stmt->bind_param("i", $vendor_id);
    $stmt->execute();
    $co = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $pending_cashout_count = $co['pending_cashout_count'] ?? 0;
    $pending_cashout_total = $co['pending_cashout_total'] ?? 0;

    /*
    |--------------------------------------------------------------------------
    | PENDING ACKNOWLEDGMENT
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS cnt FROM transactions
        WHERE vendor_id = ? AND type = 'payment' AND status = 'pending'
    ");
    $stmt->bind_param("i", $vendor_id);
    $stmt->execute();
    $pending_ack = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | RECENT TRANSACTIONS (last 5) â€” include fee columns
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT t.*, u.name AS student_name, COALESCE(pe.fee_amount, 0) AS fee_amount
        FROM transactions t
        JOIN users u ON t.user_id = u.user_id
        LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
        WHERE t.vendor_id = ? AND t.type = 'payment'
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $vendor_id);
    $stmt->execute();
    $recent_txns = fetchAll($stmt);
    $stmt->close();

    foreach ($recent_txns as &$txn) {
        $gross = (float) ($txn['amount'] ?? 0);
        $txn['platform_fee'] = $txn['status'] === 'completed' ? (float) ($txn['fee_amount'] ?? 0) : 0;
        $txn['net_amount'] = $txn['status'] === 'completed' ? round($gross - $txn['platform_fee'], 2) : $gross;
    }
    unset($txn);

    $flash_success = $_SESSION['success'] ?? '';
    $flash_error   = $_SESSION['error']   ?? '';
    unset($_SESSION['success'], $_SESSION['error']);
    ?>
 
