<?php
require_once __DIR__ . '/transaction_history_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="user-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="user-role">Student</div>
            </div>
            <nav class="nav-menu">
                <a href="../dashboard_student/dashboard_student.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../request_payment/request_payment.php" class="nav-item"><i class="fas fa-clipboard-list"></i> Request Payment (Items)</a>
                <a href="transaction_history.php" class="nav-item active"><i class="fas fa-list-alt"></i> Transaction History</a>
            </nav>
            <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'"><i class="fas fa-sign-out-alt"></i> Log Out</button>
        </aside>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Transaction History</h1>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Cash-in</div>
                    <div class="stat-value" style="color: #28a745;">₱<?php echo number_format($summary['total_cashin'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Paid</div>
                    <div class="stat-value" style="color: #dc3545;">₱<?php echo number_format($summary['total_paid'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Transactions</div>
                    <div class="stat-value"><?php echo $summary['total_count'] ?? 0; ?></div>
                </div>
            </div>

            <div class="content-card">
                <div class="search-filter-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search transactions..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <select class="filter-select" id="typeFilter" onchange="applyTypeFilter()">
                        <option value="">All Types</option>
                        <option value="cash-in" <?php echo $type_filter === 'cash-in' ? 'selected' : ''; ?>>Cash-in</option>
                        <option value="payment" <?php echo $type_filter === 'payment' ? 'selected' : ''; ?>>Payment</option>
                    </select>
                </div>
                <table class="data-table" id="transactionsTable">
                    <thead>
                        <tr><th>ID</th><th>Type</th><th>Vendor</th><th>Amount</th><th>Status</th><th>Date</th><th>Receipt</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr class="transaction-row transaction-<?php echo $t['type'] === 'cash-in' ? 'cash-in' : 'payment'; ?>">
                            <td data-label="ID"><?php echo $t['transaction_id']; ?></td>
                            <td data-label="Type">
                                <span class="type-badge type-<?php echo $t['type']; ?>">
                                    <i class="fas fa-<?php echo $t['type'] === 'cash-in' ? 'arrow-down' : 'arrow-up'; ?>"></i>
                                    <?php echo str_replace('-', ' ', $t['type']); ?>
                                </span>
                            </td>
                            <td data-label="Vendor"><?php echo $t['business_name'] ? htmlspecialchars($t['business_name']) : '-'; ?></td>
                            <td data-label="Amount" style="color: <?php echo $t['type'] === 'cash-in' ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                                <?php echo $t['type'] === 'cash-in' ? '+' : '-'; ?>₱<?php echo number_format($t['amount'], 2); ?>
                            </td>
                            <td data-label="Status"><span class="status-badge status-<?php echo $t['status']; ?>"><?php echo ucfirst($t['status']); ?></span></td>
                            <td data-label="Date"><?php echo date('M d, Y h:i A', strtotime($t['created_at'])); ?></td>
                            <td data-label="Receipt"><?php if ($t['status'] === 'completed'): ?>
                                <a class="btn btn-secondary" href="cashin_receipt.php?transaction_id=<?php echo (int) $t['transaction_id']; ?>"><i class="fas fa-receipt"></i> Receipt</a>
                            <?php else: ?>—<?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr class="transactions-empty"><td colspan="7" style="text-align: center; color: #A3ACAE; padding: 40px;">No transactions yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="../../assets/js/main.js"></script>
    <script>
    setupLiveSearch('searchInput', 'transactionsTable', [1, 2, 3]);
    
    function applyTypeFilter() {
        const type = document.getElementById('typeFilter').value;
        const search = document.getElementById('searchInput').value;
        let url = 'transaction_history.php?';
        if (type) url += 'type=' + encodeURIComponent(type) + '&';
        if (search) url += 'search=' + encodeURIComponent(search) + '&';
        window.location.href = url.slice(0, -1);
    }
    </script>
</body>
</html>
