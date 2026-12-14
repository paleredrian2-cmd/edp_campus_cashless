<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../auth/login/login.php');
    exit();
}
if (($_SESSION['role'] ?? '') !== 'cashier') {
    $paths = [
        'admin' => '../../admin/dashboard/dashboard_admin.php',
        'student' => '../../student/dashboard_student/dashboard_student.php',
        'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
    ];
    header('Location: ' . ($paths[$_SESSION['role'] ?? ''] ?? '../../auth/login/login.php'));
    exit();
}

$cashierUserId = (int) $_SESSION['user_id'];
$userName = (string) ($_SESSION['name'] ?? 'Cashier');
$csrfToken = $_SESSION['cashin_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['check_pending'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $result = $conn->query("SELECT request_id FROM cashin_requests WHERE status = 'pending'");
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $message = '';
    $success = false;
    $receipt = null;

    if (!hash_equals($csrfToken, $postedToken)) {
        $message = 'Your session token expired. Please refresh and try again.';
    } elseif (!$requestId || !in_array($action, ['approve', 'reject'], true)) {
        $message = 'Invalid cash-in request.';
    } else {
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("SELECT s.user_id, s.student_number, u.name AS student_name, u.email AS student_email, cr.amount FROM cashin_requests cr JOIN students s ON s.student_id = cr.student_id JOIN users u ON u.user_id = s.user_id WHERE cr.request_id = ? AND cr.status = 'pending' FOR UPDATE");
            $stmt->bind_param('i', $requestId);
            $stmt->execute();
            $cashin = fetchOne($stmt);
            $stmt->close();

            if (!$cashin) {
                throw new RuntimeException('This request is no longer pending or has already been processed.');
            }
            $studentId = (int) $cashin['user_id'];
            $amount = (float) $cashin['amount'];
            if ($amount <= 0) {
                throw new RuntimeException('This request has an invalid amount.');
            }

            if ($action === 'approve') {
                $stmt = $conn->prepare('UPDATE balances SET current_balance = current_balance + ? WHERE user_id = ?');
                $stmt->bind_param('di', $amount, $studentId);
                $stmt->execute();
                $balanceUpdated = $stmt->affected_rows === 1;
                $stmt->close();
                if (!$balanceUpdated) {
                    throw new RuntimeException('The student balance could not be updated.');
                }

                $type = 'cash-in';
                $status = 'completed';
                $stmt = $conn->prepare('INSERT INTO transactions (user_id, type, amount, status, processed_by) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('isdsi', $studentId, $type, $amount, $status, $cashierUserId);
                $stmt->execute();
                $transactionId = (int) $conn->insert_id;
                $stmt->close();
                if ($transactionId <= 0) {
                    throw new RuntimeException('The cash-in transaction receipt could not be created.');
                }

                $receiptLink = $conn->prepare('INSERT INTO cashin_receipts (request_id, transaction_id) VALUES (?, ?)');
                $receiptLink->bind_param('ii', $requestId, $transactionId);
                $receiptLink->execute();
                $receiptLink->close();

                $newStatus = 'approved';
                $message = 'Cash-in approved and student balance updated.';
                $receipt = [
                    'transaction_id' => $transactionId,
                    'student_name' => (string) $cashin['student_name'],
                    'student_number' => (string) ($cashin['student_number'] ?? ''),
                    'student_email' => (string) $cashin['student_email'],
                    'amount' => $amount,
                    'cashier_name' => $userName,
                    'processed_at' => date('Y-m-d H:i:s'),
                ];
            } else {
                $newStatus = 'rejected';
                $message = 'Cash-in request rejected.';
            }

            $stmt = $conn->prepare('UPDATE cashin_requests SET status = ?, cashier_user_id = ? WHERE request_id = ? AND status = \'pending\'');
            $stmt->bind_param('sii', $newStatus, $cashierUserId, $requestId);
            $stmt->execute();
            $statusUpdated = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$statusUpdated) {
                throw new RuntimeException('The request status changed before it could be saved.');
            }

            $conn->commit();
            $success = true;
            if ($action === 'approve') {
                logActivity($conn, $cashierUserId, "Approved cash-in request #{$requestId} for user #{$studentId}");
            } else {
                logActivity($conn, $cashierUserId, "Rejected cash-in request #{$requestId} for user #{$studentId}");
            }
        } catch (Throwable $e) {
            $conn->rollback();
            $message = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to process this request. Please try again.';
        }
    }
    $_SESSION['cashin_flash'] = ['success' => $success, 'message' => $message, 'receipt' => $success ? $receipt : null];
    header('Location: cashin.php');
    exit();
}

$flash = $_SESSION['cashin_flash'] ?? null;
unset($_SESSION['cashin_flash']);
$requests = [];
$recentRequests = [];
$pageError = '';

$stmt = $conn->prepare("SELECT cr.request_id, cr.student_id, cr.amount, cr.status, cr.created_at, u.name AS student_name, u.email AS student_email
    FROM cashin_requests cr
    JOIN students s ON s.student_id = cr.student_id
    JOIN users u ON u.user_id = s.user_id
    WHERE cr.status = 'pending'
    ORDER BY cr.created_at ASC");
if ($stmt) {
    $stmt->execute();
    $requests = fetchAll($stmt);
    $stmt->close();
} else {
    $pageError = 'Unable to load cash-in requests. Please check the database setup.';
}

$stmt = $conn->prepare("SELECT cr.request_id, cr.amount, cr.status, cr.created_at, u.name AS student_name, r.transaction_id
    FROM cashin_requests cr
    JOIN students s ON s.student_id = cr.student_id
    JOIN users u ON u.user_id = s.user_id
    LEFT JOIN cashin_receipts r ON r.request_id = cr.request_id
    WHERE cr.cashier_user_id = ? AND cr.status <> 'pending'
    ORDER BY cr.created_at DESC
    LIMIT 10");
if ($stmt) {
    $stmt->bind_param('i', $cashierUserId);
    $stmt->execute();
    $recentRequests = fetchAll($stmt);
    $stmt->close();
}
?>
