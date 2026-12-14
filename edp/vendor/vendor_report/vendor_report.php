<?php
require_once __DIR__ . '/vendor_report_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Report - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .report-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
            margin-bottom: 20px;
        }
        .report-toolbar label {
            font-size: 12px;
            font-weight: 600;
            color: #6c757d;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .report-toolbar input,
        .report-toolbar select {
            padding: 8px 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 14px;
            background: #fff;
            color: #333;
        }
        .report-toolbar .btn-group { display: flex; gap: 8px; margin-left: auto; flex-wrap: wrap; }
        .btn {
            padding: 9px 18px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-primary { background: #1a3c5e; color: #fff; }
        .btn-success { background: #28a745; color: #fff; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-outline { background: transparent; color: #1a3c5e; border: 1px solid #1a3c5e; }
        .btn:hover   { opacity: .88; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .summary-card {
            background: #fff;
            border-radius: 10px;
            padding: 16px 18px;
            border-left: 4px solid #1a3c5e;
            box-shadow: 0 1px 6px rgba(0,0,0,.06);
        }
        .summary-card .s-label { font-size: 10px; font-weight: 700; color: #6c757d; text-transform: uppercase; letter-spacing: .5px; }
        .summary-card .s-value { font-size: 22px; font-weight: 700; color: #1a3c5e; margin-top: 4px; line-height: 1.1; }
        .summary-card .s-sub   { font-size: 11px; color: #A3ACAE; margin-top: 3px; }
        .summary-card.green  { border-left-color: #28a745; } .summary-card.green  .s-value { color: #28a745; }
        .summary-card.amber  { border-left-color: #d97706; } .summary-card.amber  .s-value { color: #d97706; }
        .summary-card.yellow { border-left-color: #ffc107; } .summary-card.yellow .s-value { color: #d39e00; }
        .summary-card.blue   { border-left-color: #007bff; } .summary-card.blue   .s-value { color: #007bff; }
        .summary-card.dark   { border-left-color: #1a2940; } .summary-card.dark   .s-value { color: #1a2940; }

        .fee-pill { display: inline-flex; align-items: center; gap: 4px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #b45309; font-weight: 700; }
        .net-pill { display: inline-flex; align-items: center; gap: 4px; background: #d4edda; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #155724; font-weight: 700; }

        .status-badge { padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending   { background: #fff3cd; color: #856404; }
        .status-failed    { background: #f8d7da; color: #721c24; }

        .report-meta { font-size: 13px; color: #6c757d; margin-bottom: 16px; }
        .report-meta span { font-weight: 600; color: #333; }

        @media print {
            .sidebar, .report-toolbar, .btn-group, .no-print { display: none !important; }
            .dashboard-wrapper { display: block; }
            .main-content { padding: 0; margin: 0; }
            .page-header h1 { font-size: 20px; }
            .data-table { font-size: 11px; }
            body { background: #fff; }
            .content-card { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body <?php if ($print_mode): ?>onload="window.print()"<?php endif; ?>>
<div class="dashboard-wrapper">
    <aside class="sidebar no-print">
        <div class="user-profile">
            <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
            <div class="user-role">Vendor</div>
        </div>
        <nav class="nav-menu">
            <a href="../dashboard_vendor/dashboard_vendor.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../receive_payment/receive_payment.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Receive Payments</a>
            <a href="../recent_payments/recent_payments.php" class="nav-item"><i class="fas fa-credit-card"></i> Recent Payments</a>
            <a href="../cashout_requests/cashout_requests.php" class="nav-item"><i class="fas fa-wallet"></i> Cash-Out Requests</a>
            <a href="vendor_report.php" class="nav-item active"><i class="fas fa-chart-bar"></i> Reports</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Vendor Payment Report</h1>
        </div>

        <!-- Platform fee notice -->
        

        <!-- Filter toolbar -->
        <form method="GET" class="report-toolbar content-card no-print" style="padding:16px;">
            <label>From
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            </label>
            <label>To
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            </label>
            
            <label>Search
                <input type="text" name="search" placeholder="Student / Course…"
                       value="<?php echo htmlspecialchars($search); ?>" style="width:180px;">
            </label>
            <div class="btn-group">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="vendor_report.php" class="btn btn-outline"><i class="fas fa-undo"></i> Reset</a>
                <a href="vendor_report.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>&export=csv"
                   class="btn btn-success"><i class="fas fa-file-csv"></i> Export CSV</a>
                <button type="button" class="btn btn-warning" onclick="window.print()">
                    <i class="fas fa-print"></i> Print / PDF
                </button>
            </div>
        </form>

        <!-- Report metadata -->
        <p class="report-meta">
            Period: <span><?php echo date('M d, Y', strtotime($date_from)); ?></span>
            &rarr; <span><?php echo date('M d, Y', strtotime($date_to)); ?></span>
            &nbsp;|&nbsp; Generated: <span><?php echo date('M d, Y h:i A'); ?></span>
            &nbsp;|&nbsp; Vendor: <span><?php echo htmlspecialchars($vendor['business_name'] ?? $user_name); ?></span>
        </p>

        <!-- Summary cards -->
        <div class="summary-grid">
            <div class="summary-card dark">
                <div class="s-label">Student Payments</div>
                <div class="s-value">&#8369;<?php echo number_format($stats['gross_received'] ?? 0, 2); ?></div>
                <div class="s-sub">Amount paid by students</div>
            </div>
            <div class="summary-card amber">
                <div class="s-label">Historical Payment Fees</div>
                <div class="s-value">&#8369;<?php echo number_format($stats['total_fees'] ?? 0, 2); ?></div>
                <div class="s-sub">From earlier payment transactions</div>
            </div>
            <div class="summary-card green">
                <div class="s-label">Credited to Wallet</div>
                <div class="s-value">&#8369;<?php echo number_format($stats['net_received'] ?? 0, 2); ?></div>
                <div class="s-sub">Student payments less any historical fee</div>
            </div>
            
            <div class="summary-card">
                <div class="s-label">Total Transactions</div>
                <div class="s-value"><?php echo number_format($stats['total_count'] ?? 0); ?></div>
            </div>
            <div class="summary-card blue">
                <div class="s-label">Unique Students</div>
                <div class="s-value"><?php echo number_format($stats['unique_students'] ?? 0); ?></div>
            </div>
        </div>

        <!-- Transactions table -->
        <div class="content-card">
            <div style="overflow-x:auto;">
            <table class="data-table" id="reportTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Amount Paid (₱)</th>
                        <th>Historical Fee</th>
                        <th>Credited to Wallet</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="10" style="text-align:center;color:#A3ACAE;padding:40px;">
                            No transactions found for the selected period.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($payments as $i => $p):
                        $gross = $p['amount'];
                        $fee   = $p['platform_fee'];
                        $net   = $p['net_amount'];
                    ?>
                    <tr>
                        <td style="color:#6c757d;"><?php echo $i + 1; ?></td>
                        <td style="font-family:monospace;color:#5C748C;"><?php echo $p['transaction_id']; ?></td>
                        <td><?php echo htmlspecialchars($p['student_name']); ?></td>
                        <td><?php echo htmlspecialchars($p['course']); ?></td>
                        <td><?php echo htmlspecialchars($p['year_level']); ?></td>
                        <td style="font-weight:700;color:#1a2940;">&#8369;<?php echo number_format($gross, 2); ?></td>
                        <td>
                            <?php if ($fee > 0): ?>
                            <span class="fee-pill"><i class="fas fa-minus" style="font-size:9px;"></i>&#8369;<?php echo number_format($fee, 2); ?></span>
                            <?php else: ?>
                            <span style="color:#A3ACAE;font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['status'] === 'completed'): ?>
                            <span class="net-pill">&#8369;<?php echo number_format($net, 2); ?></span>
                            <?php else: ?>
                            <span style="color:#A3ACAE;font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $p['status']; ?>">
                                <?php echo ucfirst($p['status']); ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;font-size:12px;">
                            <?php echo date('M d, Y h:i A', strtotime($p['created_at'])); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <!-- Totals row -->
                    <tr style="background:#f8f9fa;font-weight:700;border-top:2px solid #dee2e6;">
                        <td colspan="5" style="text-align:right;padding-right:12px;color:#5C748C;">TOTALS</td>
                        <td style="color:#1a2940;">&#8369;<?php echo number_format($stats['gross_received'] ?? 0, 2); ?></td>
                        <td>
                            <span class="fee-pill">&#8369;<?php echo number_format($stats['total_fees'] ?? 0, 2); ?></span>
                        </td>
                        <td>
                            <span class="net-pill">&#8369;<?php echo number_format($stats['net_received'] ?? 0, 2); ?></span>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </main>
</div>

<script src="../../assets/js/main.js"></script>
</body>
</html> 
