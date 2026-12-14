<?php
require_once __DIR__ . '/dashboard_cashier_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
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
                <a href="dashboard_cashier.php" class="nav-item active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../cashin/cashin.php" class="nav-item"><i class="fas fa-money-bill-wave"></i> Process Cash-in</a>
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
                <h1 class="page-title">Today's Overview</h1>
                <span style="color: #A3ACAE;"><?php echo date('F d, Y'); ?></span>
            </div>
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Total Cash-in Today</div>
                    <div class="stat-value">₱<?php echo number_format($stats['cashin_today'], 2); ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">My Cash-In Requests</div>
                    <div class="stat-value"><?php echo $stats['pending_cashin']; ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">My Cash-Out Requests</div>
                    <div class="stat-value"><?php echo $stats['pending_cashout']; ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">Payments</div>
                    <div class="stat-value"><?php echo $stats['pending_payments']; ?></div>
                </div>
            </div>
            <div class="quick-actions" style="grid-template-columns: repeat(2, 1fr); margin-top: 20px;">
                <a href="../cashin/cashin.php" class="quick-action-card" style="text-decoration: none; color: inherit;">
                    <h4><i class="fas fa-money-bill-wave" style="color: #28a745;"></i> Process Cash-in</h4>
                    <p style="color: #5C748C; font-size: 14px;">Approve student balance</p>
                </a>
                <a href="../approve_payments/approve_payments.php" class="quick-action-card" style="text-decoration: none; color: inherit;">
                    <h4><i class="fas fa-clipboard-check" style="color: #6CA2D5;"></i>  Payments</h4>
                    <p style="color: #5C748C; font-size: 14px;">  item payments</p>
                </a>
                <a href="../cashout/cashout.php" class="quick-action-card" style="text-decoration: none; color: inherit;">
                    <h4><i class="fas fa-hand-holding-usd" style="color: #ffc107;"></i> Process Cash-out</h4>
                    <p style="color: #5C748C; font-size: 14px;">Approve vendor withdrawals</p>
                </a>
                <a href="../daily_transactions/daily_transactions.php" class="quick-action-card" style="text-decoration: none; color: inherit;">
                    <h4><i class="fas fa-calendar-day" style="color: #1A1A47;"></i> Daily Transactions</h4>
                    <p style="color: #5C748C; font-size: 14px;">View all daily activities</p>
                </a>
            </div>
        </main>
    </div>
</body>
</html>
