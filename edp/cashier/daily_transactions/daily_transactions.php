<?php
require_once __DIR__ . '/daily_transactions_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Transactions - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
                <a href="../cashout/cashout.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Process Cash-out</a>
                <a href="../approve_payments/approve_payments.php" class="nav-item"><i class="fas fa-clipboard-check"></i> Payments</a>
                <a href="daily_transactions.php" class="nav-item active"><i class="fas fa-calendar-day"></i> Daily Transactions</a>
            </nav>
            <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
                <i class="fas fa-sign-out-alt"></i> Log Out
            </button>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Daily Transactions</h1>
                <form method="GET" action="" style="display: flex; gap: 10px; align-items: center;">
                    <input type="date" name="date" class="form-control"
                        value="<?php echo htmlspecialchars($date_filter); ?>" style="width: auto;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> View
                    </button>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">My Total Cash-in</div>
                    <div class="stat-value">₱<?php echo number_format($cashin_stats['total_cashin'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">Total Payments</div>
                    <div class="stat-value">₱<?php echo number_format($payment_stats['total_payment'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">My Total Cash-out</div>
                    <div class="stat-value">₱<?php echo number_format($cashout_stats['total_cashout'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">Total Transactions</div>
                    <div class="stat-value"><?php echo $total_count; ?></div>
                </div>
            </div>

            <!-- All Transactions table -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-exchange-alt"></i>
                        All Transactions (<?php echo date('F d, Y', strtotime($date_filter)); ?>)
                    </h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>User</th><th>Role</th><th>Type</th>
                            <th>Vendor</th><th>Amount</th><th>Status</th><th>Time</th><th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo $t['transaction_id']; ?></td>
                            <td><?php echo htmlspecialchars($t['user_name']); ?></td>
                            <td><?php echo ucfirst($t['role']); ?></td>
                            <td><?php echo str_replace('-', ' ', $t['type']); ?></td>
                            <td><?php echo $t['business_name'] ? htmlspecialchars($t['business_name']) : '-'; ?></td>
                            <td>₱<?php echo number_format($t['amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $t['status']; ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('h:i A', strtotime($t['created_at'])); ?></td>
                            <td><?php if ($t['status'] === 'completed'): ?>
                                <a class="btn btn-secondary" href="transaction_receipt.php?transaction_id=<?php echo (int) $t['transaction_id']; ?>"><i class="fas fa-receipt"></i> Receipt</a>
                            <?php else: ?>—<?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center;color:#A3ACAE;padding:40px;">
                                No transactions on this date
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Cash-in and Cash-out request tables -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">

                <!-- Cash-in Requests assigned to THIS cashier -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-arrow-down"></i> My Cash-in Requests
                        </h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr><th>ID</th><th>Student</th><th>Amount</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cashins as $c): ?>
                            <tr>
                                <td><?php echo $c['request_id']; ?></td>
                                <td><?php echo htmlspecialchars($c['student_name']); ?></td>
                                <td>₱<?php echo number_format($c['amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $c['status']; ?>">
                                        <?php echo ucfirst($c['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($cashins)): ?>
                            <tr>
                                 
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Cash-out Requests assigned to THIS cashier -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-arrow-up"></i> My Cash-out Requests
                        </h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr><th>ID</th><th>Vendor</th><th>Amount</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cashouts as $c): ?>
                            <tr>
                                <td><?php echo $c['request_id']; ?></td>
                                <td><?php echo htmlspecialchars($c['business_name'] ?: $c['vendor_name']); ?></td>
                                <td>₱<?php echo number_format($c['amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $c['status']; ?>">
                                        <?php echo ucfirst($c['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($cashouts)): ?>
                            <tr>
                                 
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>
</body>
</html>
