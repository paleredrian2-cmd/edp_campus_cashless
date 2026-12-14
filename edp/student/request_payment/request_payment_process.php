<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../auth/login/login.php');
    exit();
}
if (($_SESSION['role'] ?? '') !== 'student') {
    $dashboardPaths = [
        'admin' => '../../admin/dashboard/dashboard_admin.php',
        'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
        'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
    ];
    header('Location: ' . ($dashboardPaths[$_SESSION['role'] ?? ''] ?? '../../auth/login/login.php'));
    exit();
}

$userId = (int) $_SESSION['user_id'];
$user_name = (string) ($_SESSION['name'] ?? 'Student');
$error = '';
$success = '';
$payments = [];
$csrfToken = $_SESSION['request_payment_csrf'] ??= bin2hex(random_bytes(32));

$stmt = $conn->prepare('SELECT student_id FROM students WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$student = fetchOne($stmt);
$stmt->close();
if (!$student) {
    header('Location: ../../auth/login/login.php');
    exit();
}
$studentId = (int) $student['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim((string) ($_POST['description'] ?? ''));
    $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
    $postedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        $error = 'Your form session expired. Please refresh and try again.';
    } elseif ($description === '' || mb_strlen($description) > 255) {
        $error = 'Enter a description of 1 to 255 characters.';
    } elseif ($amount === false || $amount <= 0) {
        $error = 'Enter a valid amount greater than zero.';
    } else {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare('SELECT current_balance FROM balances WHERE user_id = ? FOR UPDATE');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $wallet = fetchOne($stmt);
            $stmt->close();

            if (!$wallet) {
                throw new DomainException('Your wallet is unavailable. Please contact the administrator.');
            }

            $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS pending_total FROM payments WHERE student_id = ? AND status = 'pending'");
            $stmt->bind_param('i', $studentId);
            $stmt->execute();
            $pending = fetchOne($stmt);
            $stmt->close();

            $availableBalance = round((float) $wallet['current_balance'] - (float) ($pending['pending_total'] ?? 0), 2);
            if ($amount > $availableBalance) {
                throw new DomainException('Insufficient balance.');
            }

            $status = 'pending';
            // Pending requests belong to the shared cashier queue. The cashier
            // who handles the request is recorded when it is approved/rejected.
            $stmt = $conn->prepare('INSERT INTO payments (student_id, cashier_id, description, amount, status) VALUES (?, NULL, ?, ?, ?)');
            $stmt->bind_param('isds', $studentId, $description, $amount, $status);
            $stmt->execute();
            $stmt->close();
            logActivity($conn, $userId, 'Submitted payment request: ' . $description);
            $conn->commit();

            $_SESSION['request_payment_flash'] = ['success' => 'Payment request submitted for cashier approval.'];
            header('Location: request_payment.php');
            exit();
        } catch (DomainException $e) {
            $conn->rollback();
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $conn->rollback();
            $error = 'Could not submit the payment request. Please try again.';
        }
    }
}

if (isset($_SESSION['request_payment_flash']['success'])) {
    $success = (string) $_SESSION['request_payment_flash']['success'];
    unset($_SESSION['request_payment_flash']);
}

$stmt = $conn->prepare("SELECT p.payment_id, p.description, p.amount, p.status, p.created_at, u.name AS cashier_name FROM payments p LEFT JOIN cashiers c ON c.cashier_id = p.cashier_id LEFT JOIN users u ON u.user_id = c.user_id WHERE p.student_id = ? ORDER BY p.created_at DESC");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$payments = fetchAll($stmt);
$stmt->close();

?>
