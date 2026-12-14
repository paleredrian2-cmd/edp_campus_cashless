<?php
require_once __DIR__ . '/cashout_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Process Cash-out - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <style>
        .fee-notice {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #fff8e1;
            border: 1px solid #ffe082;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 11px;
            color: #b45309;
            font-weight: 600;
        }
        .net-amount {
            font-size: 12px;
            color: #166534;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="user-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="user-role">Cashier</div>
            </div>
            <nav class="nav-menu">
                <a href="../dashboard/dashboard_cashier.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../cashin/cashin.php" class="nav-item"><i class="fas fa-money-bill-wave"></i> Process Cash-in</a>
                <a href="cashout.php" class="nav-item active"><i class="fas fa-hand-holding-usd"></i> Process Cash-out</a>
                <a href="../approve_payments/approve_payments.php" class="nav-item"><i class="fas fa-clipboard-check"></i> Payments</a>
                <a href="../daily_transactions/daily_transactions.php" class="nav-item"><i class="fas fa-calendar-day"></i> Daily Transactions</a>
            </nav>
            <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
                <i class="fas fa-sign-out-alt"></i> Log Out
            </button>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Process Cash-out</h1>
            </div>

            <!-- Platform fee notice banner -->
            <div style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:10px;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#92400e;">
                <i class="fas fa-percent" style="color:#d97706;"></i>
                <span><strong>1% Platform Fee</strong> is automatically deducted from each cash-out.</span>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">All Pending Requests</div>
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">My Approved Today (Gross)</div>
                    <div class="stat-value">₱<?php echo number_format($stats['approved_total'], 2); ?></div>
                </div>
            </div>

            <!-- Pending cash-out requests shared by all cashiers -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clock"></i> Pending Cash-Out Requests
                    </h3>
                </div>
                <?php if (empty($pending)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="font-size: 48px; color: #28a745;"></i>
                    <h3>No pending requests</h3>
                </div>
                <?php else: ?>
                <table class="data-table" id="pendingTable">
                    <thead>
                        <tr>
                            <th>ID</th><th>Vendor</th><th>Business</th>
                            <th>Category</th><th>Requested</th><th>1% Fee</th><th>Vendor Receives</th><th>Date</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending as $p): ?>
                        <tr data-id="<?php echo $p['request_id']; ?>">
                            <td><?php echo $p['request_id']; ?></td>
                            <td><?php echo htmlspecialchars($p['owner_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['business_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['category']); ?></td>
                            <td><strong>₱<?php echo number_format($p['amount'], 2); ?></strong></td>
                            <td><span class="fee-notice"><i class="fas fa-minus"></i>₱<?php echo number_format($p['platform_fee'], 2); ?></span></td>
                            <td><span class="net-amount">₱<?php echo number_format($p['net_amount'], 2); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn edit"
                                        onclick="approveCashout(<?php echo $p['request_id']; ?>, <?php echo $p['amount']; ?>, <?php echo $p['platform_fee']; ?>, <?php echo $p['net_amount']; ?>)"
                                        title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="action-btn delete"
                                        onclick="rejectCashout(<?php echo $p['request_id']; ?>)"
                                        title="Reject">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Processed today by THIS cashier -->
            <div class="content-card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> My Processed Today</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Vendor</th><th>Business</th>
                            <th>Amount</th><th>Status</th><th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($processed)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;color:#A3ACAE;padding:40px;">
                                No processed requests today
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($processed as $p): ?>
                        <tr>
                            <td><?php echo $p['request_id']; ?></td>
                            <td><?php echo htmlspecialchars($p['owner_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['business_name']); ?></td>
                            <td>₱<?php echo number_format($p['amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $p['status']; ?>">
                                    <?php echo ucfirst($p['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('h:i A', strtotime($p['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
    function approveCashout(id, gross, fee, net) {
        Swal.fire({
            title: 'Approve Cash-out?',
            html:
                '<div style="text-align:left;font-size:14px;line-height:2;">' +
                '<div>Requested: <strong>₱' + gross.toFixed(2) + '</strong></div>' +
                '<div style="color:#b45309;">Platform fee (1%): <strong>−₱' + fee.toFixed(2) + '</strong></div>' +
                '<hr style="margin:6px 0;">' +
                '<div style="color:#166534;">Vendor receives: <strong>₱' + net.toFixed(2) + '</strong></div>' +
                '</div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                ajaxRequest('cashout_process.php', 'POST', 'action=approve&request_id=' + id, function(response) {
                    if (response.success) {
                        showToast(response.message, 'success');
                        document.querySelector('tr[data-id="' + id + '"]').remove();
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(response.message || 'An error occurred', 'error');
                    }
                });
            }
        });
    }

    function rejectCashout(id) {
        Swal.fire({
            title: 'Reject Request?',
            text: 'Are you sure you want to reject this cash-out request?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, reject',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                ajaxRequest('cashout_process.php', 'POST', 'action=reject&request_id=' + id, function(response) {
                    if (response.success) {
                        showToast(response.message, 'success');
                        document.querySelector('tr[data-id="' + id + '"]').remove();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'An error occurred', 'error');
                    }
                });
            }
        });
    }
    </script>
<script>
(function () {
    const currentIds = Array.from(document.querySelectorAll('#pendingTable tbody tr[data-id]'))
        .map((row) => row.dataset.id).sort();
    window.setInterval(async function () {
        if (document.visibilityState !== 'visible' || document.querySelector('.swal2-container')) return;
        try {
            const response = await fetch('cashout.php?check_pending=1', { cache: 'no-store' });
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
