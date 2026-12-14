<?php require_once __DIR__ . '/cashin_process.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Cash-in - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .cashin-notice { padding:12px 16px; border-radius:8px; margin-bottom:18px; }
        .cashin-notice.success { background:#e8f5eb; color:#216e36; }
        .cashin-notice.error { background:#fff0ef; color:#a12e26; }
        .cashin-table-wrap { overflow-x:auto; }
        .cashin-table { width:100%; border-collapse:collapse; min-width:760px; }
        .cashin-table th, .cashin-table td { padding:13px 15px; text-align:left; border-bottom:1px solid #e9eef3; }
        .cashin-table th { color:#5c748c; font-size:12px; text-transform:uppercase; }
        .cashin-name { font-weight:600; color:#263746; }
        .cashin-email { margin-top:4px; color:#718395; font-size:13px; }
        .cashin-actions { display:flex; gap:8px; }
        .cashin-actions form { margin:0; }
        .cashin-actions button { border:0; border-radius:6px; padding:8px 11px; color:#fff; cursor:pointer; font-weight:600; }
        .cashin-approve { background:#218838; }
        .cashin-reject { background:#c0392b; }
        .cashin-empty { text-align:center; padding:36px 14px; color:#718395; }
        .cashin-receipt { max-width:580px; margin:0 auto 20px; padding:22px; background:#fff; border:1px dashed #8293a3; border-radius:10px; color:#24364b; }
        .cashin-receipt h2, .cashin-receipt .receipt-subtitle { text-align:center; }
        .cashin-receipt h2 { margin:0 0 5px; }
        .cashin-receipt .receipt-subtitle { margin:0 0 16px; color:#718395; }
        .receipt-row { display:flex; justify-content:space-between; gap:14px; padding:8px 0; border-bottom:1px solid #edf0f2; }
        .receipt-row strong { text-align:right; }
        .receipt-actions { display:flex; justify-content:center; margin-top:16px; }
        @media print {
            body * { visibility:hidden !important; }
            #cashinReceipt, #cashinReceipt * { visibility:visible !important; }
            #cashinReceipt { position:absolute; left:0; top:0; width:100%; max-width:none; margin:0; border:0; }
            #cashinReceipt .receipt-actions { display:none !important; }
        }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="user-profile">
            <div class="user-avatar"><?php echo htmlspecialchars(strtoupper(substr($userName, 0, 1))); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
            <div class="user-role">Cashier</div>
        </div>
        <nav class="nav-menu">
            <a href="../dashboard/dashboard_cashier.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="cashin.php" class="nav-item active"><i class="fas fa-money-bill-wave"></i> Process Cash-in</a>
            <a href="../cashout/cashout.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Process Cash-out</a>
            <a href="../approve_payments/approve_payments.php" class="nav-item"><i class="fas fa-clipboard-check"></i> Payments</a>
            <a href="../daily_transactions/daily_transactions.php" class="nav-item"><i class="fas fa-calendar-day"></i> Daily Transactions</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Process Cash-in</h1>
        </div>

        <?php if ($flash): ?>
            <div class="cashin-notice <?php echo !empty($flash['success']) ? 'success' : 'error'; ?>" role="status">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>
        <?php if ($pageError !== ''): ?>
            <div class="cashin-notice error" role="alert"><?php echo htmlspecialchars($pageError); ?></div>
        <?php endif; ?>

        <?php if (!empty($flash['success']) && !empty($flash['receipt']) && is_array($flash['receipt'])): $receipt = $flash['receipt']; ?>
            <section class="cashin-receipt" id="cashinReceipt" aria-label="Cash-in receipt">
                <h2><i class="fas fa-receipt"></i> Cash-in Receipt</h2>
                <p class="receipt-subtitle">Campus Cashless</p>
                <div class="receipt-row"><span>Receipt No.</span><strong>#<?php echo (int) $receipt['transaction_id']; ?></strong></div>
                <div class="receipt-row"><span>Student</span><strong><?php echo htmlspecialchars($receipt['student_name']); ?></strong></div>
                <?php if ($receipt['student_number'] !== ''): ?>
                    <div class="receipt-row"><span>Student ID</span><strong><?php echo htmlspecialchars($receipt['student_number']); ?></strong></div>
                <?php endif; ?>
                <div class="receipt-row"><span>Email</span><strong><?php echo htmlspecialchars($receipt['student_email']); ?></strong></div>
                <div class="receipt-row"><span>Cash-in Amount</span><strong>₱<?php echo number_format((float) $receipt['amount'], 2); ?></strong></div>
                <div class="receipt-row"><span>Processed by</span><strong><?php echo htmlspecialchars($receipt['cashier_name']); ?></strong></div>
                <div class="receipt-row"><span>Date</span><strong><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($receipt['processed_at']))); ?></strong></div>
                <div class="receipt-actions"><button class="btn btn-primary" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print Receipt</button></div>
            </section>
        <?php endif; ?>

        <section class="stats-grid">
            <article class="stat-card blue">
                <div class="stat-label">All Pending Cash-in Requests</div>
                <div class="stat-value"><?php echo count($requests); ?></div>
            </article>
        </section>

        <section class="content-card">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-clock"></i> Pending Cash-in Requests</h2>
            </div>
            <div class="cashin-table-wrap">
                <table class="cashin-table" id="pendingTable">
                    <thead>
                        <tr><th>Student</th><th>Amount</th><th>Requested</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$requests): ?>
                        <tr><td colspan="4" class="cashin-empty">No pending cash-in requests.</td></tr>
                    <?php else: foreach ($requests as $request): ?>
                        <tr data-id="<?php echo (int) $request['request_id']; ?>">
                            <td>
                                <div class="cashin-name"><?php echo htmlspecialchars($request['student_name']); ?></div>
                                <div class="cashin-email"><?php echo htmlspecialchars($request['student_email']); ?></div>
                            </td>
                            <td><strong>₱<?php echo number_format((float) $request['amount'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($request['created_at']))); ?></td>
                            <td>
                                <div class="cashin-actions">
                                    <form method="post" action="cashin.php" onsubmit="return confirm('Approve this cash-in and add the amount to the student balance?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $request['request_id']; ?>">
                                        <button class="cashin-approve" type="submit" name="action" value="approve"><i class="fas fa-check"></i> Approve</button>
                                    </form>
                                    <form method="post" action="cashin.php" onsubmit="return confirm('Reject this cash-in request?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $request['request_id']; ?>">
                                        <button class="cashin-reject" type="submit" name="action" value="reject"><i class="fas fa-times"></i> Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-card" style="margin-top:20px;">
            <div class="card-header"><h2 class="card-title">Recently Processed by Me</h2></div>
            <div class="cashin-table-wrap">
                <table class="cashin-table">
                    <thead><tr><th>Student</th><th>Amount</th><th>Status</th><th>Request Date</th><th>Receipt</th></tr></thead>
                    <tbody>
                    <?php if (!$recentRequests): ?>
                        <tr><td colspan="5" class="cashin-empty">No processed cash-in requests yet.</td></tr>
                    <?php else: foreach ($recentRequests as $recent): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($recent['student_name']); ?></td>
                            <td>₱<?php echo number_format((float) $recent['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($recent['status'])); ?></td>
                            <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($recent['created_at']))); ?></td>
                            <td>
                                <?php if ($recent['status'] === 'approved'): ?>
                                    <a class="btn btn-secondary" href="cashin_receipt.php?request_id=<?php echo (int) $recent['request_id']; ?>"><i class="fas fa-receipt"></i> View / Print</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
(function () {
    const currentIds = Array.from(document.querySelectorAll('#pendingTable tbody tr[data-id]'))
        .map((row) => row.dataset.id).sort();
    window.setInterval(async function () {
        if (document.visibilityState !== 'visible') return;
        try {
            const response = await fetch('cashin.php?check_pending=1', { cache: 'no-store' });
            if (!response.ok) return;
            const data = await response.json();
            if (!Array.isArray(data.ids)) return;
            const latestIds = data.ids.map(String).sort();
            if (latestIds.join(',') !== currentIds.join(',')) window.location.reload();
        } catch (error) {
            // Keep the current queue visible if a temporary network issue occurs.
        }
    }, 7000);
})();
</script>
</body>
</html>
