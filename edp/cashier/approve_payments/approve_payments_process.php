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

// Get cashier_id
$stmt = $conn->prepare("SELECT cashier_id FROM cashiers WHERE user_id = ?");
$stmt->bind_param("i", $cashier_user_id);
$stmt->execute();
$cashier_id = $stmt->get_result()->fetch_assoc()['cashier_id'] ?? 0;
$stmt->close();

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// AJAX HANDLERS
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['check_pending'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $result = $conn->query("SELECT payment_id FROM payments WHERE status = 'pending'");
    if (!$result) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to check pending requests.']);
        exit();
    }
    $pendingIds = [];
    while ($row = $result->fetch_assoc()) {
        $pendingIds[] = (int) $row['payment_id'];
    }
    echo json_encode(['ids' => $pendingIds]);
    exit();
}

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        jsonResponse(false, 'Your session token expired. Refresh the page and try again.');
    }
    $action     = $_POST['action']     ?? '';
    $payment_id = intval($_POST['payment_id'] ?? 0);

    if ($action === 'approve') {
        $conn->begin_transaction();
        try {
                $stmt = $conn->prepare("
                    SELECT p.*, s.user_id AS student_user_id
                    FROM payments p
                    JOIN students s ON p.student_id = s.student_id
                    WHERE p.payment_id = ? AND p.status = 'pending'
                    FOR UPDATE
                ");
                $stmt->bind_param("i", $payment_id);
                $stmt->execute();
                $payment = fetchOne($stmt);
                $stmt->close();
                if (!$payment) {
                    throw new Exception('This payment is no longer pending or has already been processed.');
                }

                $paymentAmount = (float) $payment['amount'];

                // Update payment status
                $stmt = $conn->prepare("
                    UPDATE payments SET status = 'approved', cashier_id = ? WHERE payment_id = ? AND status = 'pending'
                ");
                $stmt->bind_param("ii", $cashier_id, $payment_id);
                $stmt->execute();
                $paymentUpdated = $stmt->affected_rows === 1;
                $stmt->close();
                if (!$paymentUpdated) {
                    throw new Exception('This payment has already been processed.');
                }

                // Deduct FULL (gross) amount from student balance
                $stmt = $conn->prepare("UPDATE balances SET current_balance = current_balance - ? WHERE user_id = ? AND current_balance >= ?");
                $stmt->bind_param("did", $paymentAmount, $payment['student_user_id'], $paymentAmount);
                $stmt->execute();
                $balanceUpdated = $stmt->affected_rows === 1;
                $stmt->close();
                if (!$balanceUpdated) {
                    throw new Exception('Insufficient balance. The student does not have enough funds to complete this payment.');
                }

                // Record the transaction using columns present in the database.
                $stmt = $conn->prepare("INSERT INTO transactions (user_id, payment_id, type, amount, status, processed_by) VALUES (?, ?, 'payment', ?, 'completed', ?)");
                $stmt->bind_param("iidi", $payment['student_user_id'], $payment['payment_id'], $paymentAmount, $cashier_user_id);
                $stmt->execute();
                $txn_id = $stmt->insert_id;
                $stmt->close();

                $conn->commit();
                logActivity($conn, $cashier_user_id,
                    "Approved payment #{$payment_id} â€” amount: â‚±{$paymentAmount}"
                );
                jsonResponse(true, "Payment approved. Full amount collected: â‚±" . number_format($paymentAmount, 2) . ".");

        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(false, 'Error: ' . $e->getMessage());
        }
    }

    if ($action === 'reject') {
        $stmt = $conn->prepare("
            UPDATE payments
            SET status = 'rejected', cashier_id = ?
            WHERE payment_id = ?
              AND status = 'pending'
        ");
        $stmt->bind_param("ii", $cashier_id, $payment_id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected > 0) {
            logActivity($conn, $cashier_user_id, "Rejected payment #{$payment_id}");
            jsonResponse(true, 'Payment rejected');
        } else {
            jsonResponse(false, 'This payment is no longer pending or has already been processed.');
        }
    }

    exit;
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// Pending requests are shared by all cashiers; processed history stays cashier-specific.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

// All cashiers can review pending payments.
$stmt = $conn->prepare("
    SELECT p.*, u.name AS student_name, s.course, s.year_level
    FROM payments p
    JOIN students s ON p.student_id = s.student_id
    JOIN users    u ON s.user_id    = u.user_id
    WHERE p.status = 'pending'
    ORDER BY p.created_at DESC
");
$stmt->execute();
$pending_raw = fetchAll($stmt);
$stmt->close();

$pending = $pending_raw;

// Processed payments today by THIS cashier
$stmt = $conn->prepare("
    SELECT p.*, u.name AS student_name, u2.name AS cashier_name
    FROM payments p
    JOIN students s ON p.student_id  = s.student_id
    JOIN users    u ON s.user_id     = u.user_id
    LEFT JOIN cashiers c  ON p.cashier_id  = c.cashier_id
    LEFT JOIN users   u2  ON c.user_id     = u2.user_id
    WHERE p.status     != 'pending'
      AND p.cashier_id  = ?
      AND DATE(p.updated_at) = CURDATE()
    ORDER BY p.updated_at DESC
");
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$processed = fetchAll($stmt);
$stmt->close();

// Pending count is shared; completed-work stats are cashier-specific.
$stmt = $conn->prepare("
    SELECT COUNT(*) AS count FROM payments
    WHERE status = 'pending'
");
$stmt->execute();
$stats['pending'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS count FROM payments
    WHERE status = 'approved' AND cashier_id = ? AND DATE(updated_at) = CURDATE()
");
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$stats['approved_today'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT SUM(amount) AS total FROM payments
    WHERE status = 'approved' AND cashier_id = ? AND DATE(updated_at) = CURDATE()
");
$stmt->bind_param("i", $cashier_id);
$stmt->execute();
$stats['total_approved'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

?>
 
