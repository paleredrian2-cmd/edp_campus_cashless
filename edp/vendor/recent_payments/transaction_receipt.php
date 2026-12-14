<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'vendor') {
    header('Location: ../../auth/login/login.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$transactionId = filter_input(INPUT_GET, 'transaction_id', FILTER_VALIDATE_INT);
$receipt = null;
if ($transactionId && $transactionId > 0) {
    $stmt = $conn->prepare("SELECT t.transaction_id, t.amount, t.status, t.created_at,
            student.name AS student_name, s.student_number, v.business_name,
            pe.fee_amount
        FROM transactions t
        JOIN vendors v ON v.vendor_id = t.vendor_id
        JOIN users student ON student.user_id = t.user_id
        LEFT JOIN students s ON s.user_id = t.user_id
        LEFT JOIN platform_earnings pe ON pe.transaction_id = t.transaction_id
        WHERE t.transaction_id = ? AND v.user_id = ? AND t.type = 'payment' AND t.status = 'completed'
        LIMIT 1");
    $stmt->bind_param('ii', $transactionId, $userId);
    $stmt->execute();
    $receipt = fetchOne($stmt);
    $stmt->close();
}
if (!$receipt) {
    http_response_code(404);
}
$fee = (float) ($receipt['fee_amount'] ?? 0);
$net = $receipt ? (float) $receipt['amount'] - $fee : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - Campus Cashless</title>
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
            <p>This completed payment could not be found for your vendor account.</p>
            <a class="btn btn-primary" href="recent_payments.php">Back to Recent Payments</a>
        </section>
    <?php else: ?>
        <section class="receipt-card" id="receiptCard">
            <h1><i class="fas fa-receipt"></i> Payment Receipt</h1>
            <p class="receipt-brand">Campus Cashless</p>
            <div class="receipt-line"><span>Receipt No.</span><strong>#<?php echo (int) $receipt['transaction_id']; ?></strong></div>
            <div class="receipt-line"><span>Student</span><strong><?php echo htmlspecialchars($receipt['student_name']); ?></strong></div>
            <?php if (!empty($receipt['student_number'])): ?><div class="receipt-line"><span>Student ID</span><strong><?php echo htmlspecialchars($receipt['student_number']); ?></strong></div><?php endif; ?>
            <div class="receipt-line"><span>Vendor</span><strong><?php echo htmlspecialchars($receipt['business_name']); ?></strong></div>
            <div class="receipt-line receipt-amount"><span>Amount Paid</span><strong>&#8369;<?php echo number_format((float) $receipt['amount'], 2); ?></strong></div>
            <?php if ($fee > 0): ?>
                <div class="receipt-line"><span>Historical Payment Fee</span><strong>&#8369;<?php echo number_format($fee, 2); ?></strong></div>
                <div class="receipt-line"><span>Credited to Wallet</span><strong>&#8369;<?php echo number_format($net, 2); ?></strong></div>
            <?php endif; ?>
            <div class="receipt-line"><span>Status</span><strong><?php echo htmlspecialchars(ucfirst($receipt['status'])); ?></strong></div>
            <div class="receipt-line"><span>Date</span><strong><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($receipt['created_at']))); ?></strong></div>
            <div class="receipt-buttons">
                <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print Receipt</button>
                <a class="btn btn-secondary" href="recent_payments.php">Back</a>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
