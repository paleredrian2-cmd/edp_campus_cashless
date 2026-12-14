<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'cashier') {
    header("Location: ../../auth/login/login.php");
    exit();
}

$user_name       = $_SESSION['name'];
$cashier_user_id = $_SESSION['user_id'];

// â”€â”€ Platform fee constant (1%) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
define('PLATFORM_FEE_RATE', 0.0100);

// Get cashier_id
$stmt = $conn->prepare("SELECT cashier_id FROM cashiers WHERE user_id = ?");
$stmt->bind_param("i", $cashier_user_id);
$stmt->execute();
$cashier_id = $stmt->get_result()->fetch_assoc()['cashier_id'] ?? 0;
$stmt->close();

// â”€â”€ AJAX handlers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['check_pending'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $result = $conn->query("SELECT request_id FROM cashout_requests WHERE status = 'pending'");
    if (!$result) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to check pending requests.']);
        exit();
    }
    $pendingIds = [];
    while ($row = $result->fetch_assoc()) {
        $pendingIds[] = (int) $row['request_id'];
    }
    echo json_encode(['ids' => $pendingIds]);
    exit();
}

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        jsonResponse(false, 'Your session token expired. Refresh the page and try again.');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $request_id = intval($_POST['request_id'] ?? 0);

        $conn->begin_transaction();
        try {
                $stmt = $conn->prepare("
                    SELECT * FROM cashout_requests
                    WHERE request_id = ? AND status = 'pending'
                    FOR UPDATE
                ");
                $stmt->bind_param("i", $request_id);
                $stmt->execute();
                $request = fetchOne($stmt);
                $stmt->close();
                if (!$request) {
                    throw new Exception('This request is no longer pending or has already been processed.');
                }

                // â”€â”€ Fee calculation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
                $gross_amount = $request['amount'];
                $platform_fee = round($gross_amount * PLATFORM_FEE_RATE, 2);
                $net_amount   = $gross_amount - $platform_fee;
                // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

                // Mark approved
                $stmt = $conn->prepare("
                    UPDATE cashout_requests
                    SET status = 'approved', cashier_user_id = ?, cashier_id = ?
                    WHERE request_id = ? AND status = 'pending'
                ");
                $stmt->bind_param("iii", $cashier_user_id, $cashier_id, $request_id);
                $stmt->execute();
                $requestUpdated = $stmt->affected_rows === 1;
                $stmt->close();
                if (!$requestUpdated) {
                    throw new Exception('This request has already been processed.');
                }

                // Get vendor's user_id
                $stmt = $conn->prepare("SELECT user_id FROM vendors WHERE vendor_id = ?");
                $stmt->bind_param("i", $request['vendor_id']);
                $stmt->execute();
                $vendor = fetchOne($stmt);
                $stmt->close();

                if (!$vendor) throw new Exception("Vendor not found");
                $vendor_user_id = $vendor['user_id'];

                // Check sufficient balance (gross amount must be available)
                $stmt = $conn->prepare("
                    SELECT current_balance FROM balances
                    WHERE user_id = ? FOR UPDATE
                ");
                $stmt->bind_param("i", $vendor_user_id);
                $stmt->execute();
                $vendor_balance = $stmt->get_result()->fetch_assoc()['current_balance'] ?? 0;
                $stmt->close();

                if ($gross_amount > $vendor_balance) {
                    throw new Exception('Insufficient balance. The vendor does not have enough funds to complete this cash-out.');
                }

                // Deduct GROSS from vendor balance (they receive cash minus the fee)
                $stmt = $conn->prepare("
                    UPDATE balances
                    SET current_balance = current_balance - ?
                    WHERE user_id = ?
                ");
                $stmt->bind_param("di", $gross_amount, $vendor_user_id);
                $stmt->execute();
                $stmt->close();

                // Store the gross transaction and keep the fee in platform_earnings.
                $stmt = $conn->prepare("INSERT INTO transactions (user_id, vendor_id, type, amount, status, processed_by) VALUES (?, ?, 'cash-out', ?, 'completed', ?)");
                $stmt->bind_param("iidi", $vendor_user_id, $request['vendor_id'], $gross_amount, $cashier_user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to record transaction: " . $stmt->error);
                }
                $txn_id = $stmt->insert_id;
                $stmt->close();

                // Log platform earning
                $stmt = $conn->prepare("
                    INSERT INTO platform_earnings (transaction_id, fee_amount)
                    VALUES (?, ?)
                ");
                $stmt->bind_param("id", $txn_id, $platform_fee);
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                logActivity($conn, $cashier_user_id,
                    "Approved cash-out request #{$request_id} â€” gross: â‚±{$gross_amount}, fee: â‚±{$platform_fee}, vendor net: â‚±{$net_amount}"
                );
                jsonResponse(true, "Cash-out approved. Vendor receives â‚±" . number_format($net_amount, 2) . " (1% fee: â‚±" . number_format($platform_fee, 2) . ")");

        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(false, 'Error: ' . $e->getMessage());
        }
    }

    if ($action === 'reject') {
        $request_id = intval($_POST['request_id'] ?? 0);

        $stmt = $conn->prepare("
            UPDATE cashout_requests
            SET status = 'rejected', cashier_user_id = ?, cashier_id = ?
            WHERE request_id = ? AND status = 'pending'
        ");
        $stmt->bind_param("iii", $cashier_user_id, $cashier_id, $request_id);
        $stmt->execute();
        $requestUpdated = $stmt->affected_rows === 1;
        $stmt->close();

        if (!$requestUpdated) {
            jsonResponse(false, 'This request is no longer pending or has already been processed.');
        }

        logActivity($conn, $cashier_user_id, "Rejected cash-out request #{$request_id}");
        jsonResponse(true, 'Cash-out rejected successfully');
    }

    exit;
}

// â”€â”€ Page data â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

// All cashiers share the pending queue.
$stmt = $conn->prepare("
    SELECT c.*, v.business_name, v.category, u.name AS owner_name
    FROM cashout_requests c
    JOIN vendors v ON c.vendor_id = v.vendor_id
    JOIN users u ON v.user_id = u.user_id
    WHERE c.status = 'pending'
    ORDER BY c.created_at DESC
");
$stmt->execute();
$result  = $stmt->get_result();
$pending = [];
while ($row = $result->fetch_assoc()) {
    // Pre-calculate fee for display
    $row['platform_fee'] = round($row['amount'] * PLATFORM_FEE_RATE, 2);
    $row['net_amount']   = $row['amount'] - $row['platform_fee'];
    $pending[] = $row;
}
$stmt->close();

// Processed today by this cashier
$stmt = $conn->prepare("
    SELECT c.*, v.business_name, u.name AS owner_name
    FROM cashout_requests c
    JOIN vendors v ON c.vendor_id = v.vendor_id
    JOIN users u ON v.user_id = u.user_id
    WHERE c.status != 'pending'
      AND c.cashier_id = ?
      AND DATE(c.created_at) = CURDATE()
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$result    = $stmt->get_result();
$processed = [];
while ($row = $result->fetch_assoc()) $processed[] = $row;
$stmt->close();

// Stats
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM cashout_requests
    WHERE status = 'pending'
");
$stmt->execute();
$stats['pending'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT SUM(amount) as total FROM cashout_requests
    WHERE status = 'approved'
      AND cashier_id = ?
      AND DATE(created_at) = CURDATE()
");
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$stats['approved_total'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();
?>
