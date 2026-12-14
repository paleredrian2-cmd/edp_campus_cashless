<?php
require_once __DIR__ . '/receive_payment_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Payments - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="user-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="user-role">Vendor</div>
            </div>
            <nav class="nav-menu">
                <a href="../dashboard_vendor/dashboard_vendor.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="receive_payment.php" class="nav-item active"><i class="fas fa-hand-holding-usd"></i> Receive Payments</a>
                <a href="../recent_payments/recent_payments.php" class="nav-item"><i class="fas fa-credit-card"></i> Recent Payments</a>
                <a href="../cashout_requests/cashout_requests.php" class="nav-item"><i class="fas fa-wallet"></i> Cash-Out Requests</a>
                <a href="../vendor_report/vendor_report.php" class="nav-item"><i class="fas fa-wallet"></i> Reports</a>
            </nav>
            <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
                <i class="fas fa-sign-out-alt"></i> Log Out
            </button>
        </aside>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Receive Payments</h1>
            </div>

            <div class="stats-grid">
                <div class="stat-card" style="border-left-color: #28a745;">
                    <div class="stat-label">Received Today</div>
                    <div class="stat-value" style="color: #28a745;">₱<?php echo number_format($stats['today_received'] ?? 0, 2); ?></div>
                </div>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> Completed Payments</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($completed)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #A3ACAE; padding: 40px;">
                                No completed payments yet
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($completed as $c): ?>
                        <tr>
                            <td><?php echo $c['transaction_id']; ?></td>
                            <td><?php echo htmlspecialchars($c['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($c['course']); ?></td>
                            <td>₱<?php echo number_format($c['amount'], 2); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($c['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="../../assets/js/main.js"></script>
</body>
</html>
