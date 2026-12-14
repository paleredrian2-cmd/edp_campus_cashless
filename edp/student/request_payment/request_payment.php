<?php
require_once __DIR__ . '/request_payment_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Payment (Controller Items) - Campus Cashless</title>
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
                <div class="user-role">Student</div>
            </div>
            <nav class="nav-menu">
                <a href="../dashboard_student/dashboard_student.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="request_payment.php" class="nav-item active"><i class="fas fa-clipboard-list"></i> Request Payment (Items)</a>
                <a href="../transaction_history/transaction_history.php" class="nav-item"><i class="fas fa-list-alt"></i> Transaction History</a>
            </nav>
            <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
                <i class="fas fa-sign-out-alt"></i> Log Out
            </button>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Request Payment (Items)</h1>
            </div>

            <?php if ($error): ?>
            <div class="toast error" style="margin-bottom: 20px; display: flex;">
                <i class="fas fa-times-circle"></i>&nbsp;<?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="toast success" style="margin-bottom: 20px; display: flex;">
                <i class="fas fa-check-circle"></i>&nbsp;<?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <!-- ── New Payment Request Form ── -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-plus-circle"></i> New Payment Request</h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">
                        <label>Item / Description</label>
                        <input
                            type="text"
                            name="description"
                            class="form-control"
                            placeholder="e.g., School Uniform, ID Card, Laboratory Fee"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Amount (₱)</label>
                        <input
                            type="number"
                            name="amount"
                            class="form-control"
                            min="1"
                            step="0.01"
                            placeholder="Enter amount"
                            required
                        >
                    </div>

                    
                       

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>

                </form>
            </div>

            <!-- ── Payment History Table ── -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> My Payment Requests</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Cashier</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?php echo $p['payment_id']; ?></td>
                            <td><?php echo htmlspecialchars($p['description']); ?></td>
                            <td>₱<?php echo number_format($p['amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $p['status']; ?>">
                                    <?php echo ucfirst($p['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $p['cashier_name'] ? htmlspecialchars($p['cashier_name']) : '-'; ?></td>
                            <td><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #A3ACAE; padding: 40px;">
                                No payment requests yet
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
    <script src="../../assets/js/main.js"></script>
</body>
</html>
