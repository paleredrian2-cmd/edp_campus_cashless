<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../../auth/login/login.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard_student/dashboard_student.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$postedToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = (string) ($_SESSION['quick_request_csrf'] ?? '');
$requestType = (string) ($_POST['request_type'] ?? '');
$successMessage = '';
$errorMessage = '';

try {
    if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        throw new RuntimeException('Your session expired. Refresh the page and try again.');
    }

    $stmt = $conn->prepare('SELECT student_id FROM students WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = fetchOne($stmt);
    $stmt->close();
    if (!$student) {
        throw new RuntimeException('Your student account could not be found.');
    }
    $studentId = (int) $student['student_id'];

    $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($amount === false || $amount <= 0 || $amount > 1000000) {
        throw new RuntimeException('Enter an amount greater than zero and no more than â‚±1,000,000.');
    }

    if ($requestType === 'cashin') {
        $cashier = findAvailableCashier($conn);
        if (!$cashier) {
            throw new RuntimeException('No active cashier is available right now. Please try again later.');
        }

        $cashierUserId = (int) $cashier['user_id'];
        $stmt = $conn->prepare("INSERT INTO cashin_requests (student_id, cashier_user_id, amount, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param('iid', $studentId, $cashierUserId, $amount);
        $stmt->execute();
        $requestId = (int) $conn->insert_id;
        $stmt->close();
        logActivity($conn, $userId, "Submitted cash-in request #{$requestId}");
        $successMessage = 'Cash-in request assigned to ' . $cashier['name'] . ' for approval.';
    } elseif ($requestType === 'payment') {
        $vendorId = filter_var($_POST['vendor_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$vendorId || $vendorId <= 0) {
            throw new RuntimeException('Choose a vendor to pay.');
        }

        $stmt = $conn->prepare("SELECT v.vendor_id, v.user_id FROM vendors v JOIN users u ON u.user_id = v.user_id WHERE v.vendor_id = ? AND v.status = 'active' AND u.status = 'active' LIMIT 1");
        $stmt->bind_param('i', $vendorId);
        $stmt->execute();
        $vendor = fetchOne($stmt);
        $stmt->close();
        if (!$vendor) {
            throw new RuntimeException('This vendor is unavailable. Choose an active vendor.');
        }

        $vendorUserId = (int) $vendor['user_id'];
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('SELECT user_id, current_balance FROM balances WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE');
            $stmt->bind_param('ii', $userId, $vendorUserId);
            $stmt->execute();
            $balanceRows = fetchAll($stmt);
            $stmt->close();
            $balances = [];
            foreach ($balanceRows as $row) {
                $balances[(int) $row['user_id']] = (float) $row['current_balance'];
            }
            if (!array_key_exists($userId, $balances)) {
                throw new RuntimeException('Your wallet is unavailable. Please contact the administrator.');
            }
            if ($balances[$userId] < $amount) {
                throw new RuntimeException('Insufficient balance.');
            }
            if (!array_key_exists($vendorUserId, $balances)) {
                throw new RuntimeException('The vendor wallet is unavailable. Please try again later.');
            }

            $stmt = $conn->prepare('UPDATE balances SET current_balance = current_balance - ? WHERE user_id = ? AND current_balance >= ?');
            $stmt->bind_param('did', $amount, $userId, $amount);
            $stmt->execute();
            $deducted = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$deducted) {
                throw new RuntimeException('The payment could not be deducted from your wallet.');
            }

            $stmt = $conn->prepare('UPDATE balances SET current_balance = current_balance + ? WHERE user_id = ?');
            $stmt->bind_param('di', $amount, $vendorUserId);
            $stmt->execute();
            $credited = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$credited) {
                throw new RuntimeException('The vendor wallet could not be credited.');
            }

            $type = 'payment';
            $status = 'completed';
            $stmt = $conn->prepare('INSERT INTO transactions (user_id, vendor_id, type, amount, status) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('iisds', $userId, $vendorId, $type, $amount, $status);
            $stmt->execute();
            $transactionId = (int) $conn->insert_id;
            $stmt->close();
            if ($transactionId <= 0) {
                throw new RuntimeException('The payment record could not be created.');
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }

        logActivity($conn, $userId, "Paid vendor #{$vendorId} â‚±" . number_format($amount, 2) . " (transaction #{$transactionId})");
        $successMessage = 'Payment completed successfully.';
    } else {
        throw new RuntimeException('Invalid request. Please try again from your dashboard.');
    }
} catch (Throwable $e) {
    $errorMessage = $e instanceof mysqli_sql_exception
        ? 'Your request could not be processed. Please try again.'
        : ($e instanceof RuntimeException ? $e->getMessage() : 'Your request could not be processed. Please try again.');
}

$_SESSION['quick_request_flash'] = [
    'success' => $successMessage !== '',
    'message' => $successMessage !== '' ? $successMessage : $errorMessage,
];
header('Location: ../dashboard_student/dashboard_student.php');
exit();
