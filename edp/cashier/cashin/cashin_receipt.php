<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'cashier') {
    header('Location: ../../auth/login/login.php');
    exit();
}

$cashierUserId = (int) $_SESSION['user_id'];
$requestId = filter_input(INPUT_GET, 'request_id', FILTER_VALIDATE_INT);
$receipt = null;

if ($requestId && $requestId > 0) {
    $stmt = $conn->prepare("SELECT cr.request_id, cr.amount, cr.created_at AS request_date,
            s.user_id AS student_user_id, s.student_number, u.name AS student_name,
            m.transaction_id, t.created_at AS transaction_date
        FROM cashin_requests cr
        JOIN students s ON s.student_id = cr.student_id
        JOIN users u ON u.user_id = s.user_id
        LEFT JOIN cashin_receipts m ON m.request_id = cr.request_id
        LEFT JOIN transactions t ON t.transaction_id = m.transaction_id
        WHERE cr.request_id = ? AND cr.cashier_user_id = ? AND cr.status = 'approved'
          AND (t.processed_by = ? OR t.transaction_id IS NULL)
        LIMIT 1");
    $stmt->bind_param('iii', $requestId, $cashierUserId, $cashierUserId);
    $stmt->execute();
    $receipt = fetchOne($stmt);
    $stmt->close();

    if ($receipt && empty($receipt['transaction_id'])) {
        $stmt = $conn->prepare("SELECT transaction_id, created_at
            FROM transactions
            WHERE user_id = ? AND processed_by = ? AND type = 'cash-in' AND status = 'completed'
              AND amount = ? AND created_at >= ?
            ORDER BY created_at ASC LIMIT 1");
        $stmt->bind_param('iids', $receipt['student_user_id'], $cashierUserId, $receipt['amount'], $receipt['request_date']);
        $stmt->execute();
        $legacyTransaction = fetchOne($stmt);
        $stmt->close();
        if ($legacyTransaction) {
            $receipt['transaction_id'] = $legacyTransaction['transaction_id'];
            $receipt['transaction_date'] = $legacyTransaction['created_at'];
        }
    }

    if (!$receipt || empty($receipt['transaction_id'])) {
        $receipt = null;
    }
}

if (!$receipt) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash-in Receipt - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background:#f3f6fa; }
        .receipt-page { max-width:600px; margin:48px auto; padding:0 16px; }
        .receipt-card { background:#fff; border:1px dashed #8796a5; border-radius:12px; padding:28px; color:#24364b; }
        .receipt-card h1 { margin:0; text-align:center; font-size:24px; }
        .receipt-brand { margin:6px 0 22px; text-align:center; color:#718395; }
        .receipt-line { display:flex; justify-content:space-between; gap:16px; padding:11px 0; border-bottom:1px solid #edf0f2; }
        .receipt-line strong { text-align:right; }
        .receipt-amount { font-size:20px; }
        .receipt-buttons { display:flex; justify-content:center; gap:10px; margin-top:22px; }
        @media print {
            body { background:#fff; }
            body * { visibility:hidden !important; }
            #receiptCard, #receiptCard * { visibility:visible !important; }
            #receiptCard { position:absolute; left:0; top:0; width:100%; max-width:none; border:0; box-shadow:none; }
            .receipt-buttons { display:none !important; }
        }
    </style>
</head>
<body>
<main class="receipt-page">
    <?php if (!$receipt): ?>
        <section class="receipt-card">
            <h1>Receipt unavailable</h1>
            <p>The transaction receipt could not be found for this approved cash-in.</p>
            <a class="btn btn-primary" href="cashin.php">Back to Process Cash-in</a>
        </section>
    <?php else: ?>
        <section class="receipt-card" id="receiptCard">
            <h1><i class="fas fa-receipt"></i> Cash-in Receipt</h1>
            <p class="receipt-brand">Campus Cashless</p>
            <div class="receipt-line"><span>Receipt No.</span><strong>#<?php echo (int) $receipt['transaction_id']; ?></strong></div>
            <div class="receipt-line"><span>Student</span><strong><?php echo htmlspecialchars($receipt['student_name']); ?></strong></div>
            <?php if (!empty($receipt['student_number'])): ?><div class="receipt-line"><span>Student ID</span><strong><?php echo htmlspecialchars($receipt['student_number']); ?></strong></div><?php endif; ?>
            <div class="receipt-line receipt-amount"><span>Cash-in Amount</span><strong>&#8369;<?php echo number_format((float) $receipt['amount'], 2); ?></strong></div>
            <div class="receipt-line"><span>Processed by</span><strong><?php echo htmlspecialchars((string) ($_SESSION['name'] ?? 'Cashier')); ?></strong></div>
            <div class="receipt-line"><span>Date</span><strong><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($receipt['transaction_date'] ?: $receipt['request_date']))); ?></strong></div>
            <div class="receipt-buttons">
                <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print Receipt</button>
                <a class="btn btn-secondary" href="cashin.php">Back</a>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
