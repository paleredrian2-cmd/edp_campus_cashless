<?php
require_once __DIR__ . '/generate_report_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Generate Reports - Campus Cashless</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
<style>
    .earnings-hero {
        background: linear-gradient(135deg, #1a2940 0%, #2d4a6e 100%);
        border-radius: 14px;
        padding: 20px 26px;
        margin-bottom: 24px;
        color: #fff;
        display: flex;
        gap: 24px;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        box-shadow: 0 4px 18px rgba(26,41,64,0.18);
    }
    .earnings-hero .eh-icon {
        width: 52px; height: 52px;
        border-radius: 12px;
        background: rgba(255,255,255,0.12);
        display: flex; align-items: center; justify-content: center;
        font-size: 24px; flex-shrink: 0;
    }
    .earnings-hero .eh-main { flex: 1; min-width: 200px; }
    .earnings-hero .eh-label {
        font-size: 11px; opacity: .72; text-transform: uppercase; letter-spacing: .8px; font-weight: 700;
    }
    .earnings-hero .eh-value { font-size: 42px; font-weight: 800; line-height: 1.1; margin: 5px 0; }
    .earnings-hero .eh-sub { font-size: 13px; opacity: .78; }
    .earnings-hero .eh-splits { display: flex; gap: 18px; flex-wrap: wrap; }
    .earnings-hero .eh-split { text-align: right; min-width: 90px; }
    .earnings-hero .eh-split .sv { font-size: 20px; font-weight: 800; }
    .earnings-hero .eh-split .sl { font-size: 10px; opacity: .72; text-transform: uppercase; margin-top: 2px; }
    .fee-badge {
        display: inline-flex; align-items: center; gap: 4px;
        background: #fff8e1; border: 1px solid #ffe082;
        border-radius: 6px; padding: 2px 7px;
        font-size: 11px; color: #b45309; font-weight: 700;
    }
    .report-section-title {
        display: flex; align-items: center; gap: 8px;
        font-size: 15px; font-weight: 700; color: #1a2940;
        margin: 4px 0 14px;
    }
</style>
</head>
<body class="admin-dashboard-page">
<div class="dashboard-wrapper">
<aside class="sidebar">
    <div class="user-profile">
        <div class="user-avatar"><?php echo strtoupper(substr(htmlspecialchars($user_name), 0, 1)); ?></div>
        <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
        <div class="user-role">Admin</div>
    </div>
    <nav class="nav-menu">
        <a href="../dashboard/dashboard_admin.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
        <a href="../manage_user/manage_users.php" class="nav-item"><i class="fas fa-users"></i> Manage Users</a>
        <a href="../monitor_transaction/monitor_trasactions.php" class="nav-item"><i class="fas fa-exchange-alt"></i> Monitor Transactions</a>
        <a href="../manage_vendor/manage_vendor.php" class="nav-item"><i class="fas fa-store"></i> Manage Vendors</a>
        <a href="generate_report.php" class="nav-item active"><i class="fas fa-chart-bar"></i> Generate Reports</a>
        <a href="../active_log/activity_log.php" class="nav-item"><i class="fas fa-history"></i> Activity Log</a>
    </nav>
    <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
        <i class="fas fa-sign-out-alt"></i> Log Out
    </button>
</aside>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Generate Reports</h1>
        <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
    </div>

    <!-- ── Transaction summary stats ──────────────────────────────────────── -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total Revenue (Payments)</div><div class="stat-value">₱<?php echo number_format($report_stats['revenue'], 2); ?></div></div>
        <div class="stat-card"><div class="stat-label">Total Cash-In</div><div class="stat-value">₱<?php echo number_format($report_stats['cashin'], 2); ?></div></div>
        <div class="stat-card"><div class="stat-label">Total Cash-Out</div><div class="stat-value">₱<?php echo number_format($report_stats['cashout'], 2); ?></div></div>
        <div class="stat-card"><div class="stat-label">Total Transactions</div><div class="stat-value"><?php echo htmlspecialchars($report_stats['total_transactions']); ?></div></div>
    </div>

    <!-- ── Platform Earnings Hero ──────────────────────────────────────────── -->
    <div class="report-section-title">
        <i class="fas fa-percent" style="color:#d97706;"></i> Platform Earnings (1% Fee)
    </div>
    <div class="earnings-hero">
        <div class="eh-icon"><i class="fas fa-coins"></i></div>
        <div class="eh-main">
            <div class="eh-label">All-Time Platform Revenue</div>
            <div class="eh-value">₱<?php echo number_format($fee_stats['total_fees_all_time'], 2); ?></div>
            <div class="eh-sub"><?php echo number_format($fee_stats['total_fee_transactions']); ?> fee-bearing transactions · 1% rate</div>
        </div>
        <div class="eh-splits">
            <div class="eh-split">
                <div class="sv">₱<?php echo number_format($fee_stats['fees_today'], 2); ?></div>
                <div class="sl">Today</div>
            </div>
            <div class="eh-split">
                <div class="sv">₱<?php echo number_format($fee_stats['fees_this_week'], 2); ?></div>
                <div class="sl">This Week</div>
            </div>
            <div class="eh-split">
                <div class="sv">₱<?php echo number_format($fee_stats['fees_this_month'], 2); ?></div>
                <div class="sl">This Month</div>
            </div>
        </div>
    </div>

    <!-- ── Charts row ──────────────────────────────────────────────────────── -->
    <div class="charts-row">
        <div class="content-card">
            <div class="card-header"><h3 class="card-title">Revenue Trend (Gross)</h3></div>
            <div class="chart-container"><canvas id="revenueChart"></canvas></div>
        </div>
        <div class="content-card">
            <div class="card-header"><h3 class="card-title">Platform Fees (Last 6 Months)</h3></div>
            <div class="chart-container"><canvas id="feesChart"></canvas></div>
        </div>
    </div>

    <div class="charts-row">
        <div class="content-card">
            <div class="card-header"><h3 class="card-title">Transaction Distribution</h3></div>
            <div class="chart-container"><canvas id="distributionChart"></canvas></div>
        </div>

        <!-- Recent platform earnings mini-table -->
        <div class="content-card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-coins" style="color:#d97706;"></i> Recent Platform Fees</h3></div>
            <table class="data-table">
                <thead><tr><th>Txn #</th><th>Type</th><th>User</th><th>Gross</th><th>Fee</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($recent_fees as $f): ?>
                <tr>
                    <td><?php echo $f['transaction_id']; ?></td>
                    <td><?php echo str_replace('-', ' ', ucfirst($f['txn_type'])); ?></td>
                    <td><?php echo htmlspecialchars($f['user_name']); ?></td>
                    <td>₱<?php echo number_format($f['txn_amount'], 2); ?></td>
                    <td><span class="fee-badge"><i class="fas fa-percent"></i>₱<?php echo number_format($f['fee_amount'], 2); ?></span></td>
                    <td><?php echo date('M d, h:i A', strtotime($f['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_fees)): ?>
                <tr><td colspan="6" style="text-align:center;color:#A3ACAE;padding:24px;">No fee records yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── All recent transactions ─────────────────────────────────────────── -->
    <div class="content-card">
        <div class="card-header"><h3 class="card-title">Recent Transactions</h3></div>
        <table class="data-table">
            <thead><tr><th>Date</th><th>Type</th><th>Name</th><th>Role</th><th>Gross</th><th>Fee</th><th>Net</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td><?php echo date('n-j-Y', strtotime($r['created_at'])); ?></td>
                <td><?php echo str_replace('-', ' ', htmlspecialchars($r['type'])); ?></td>
                <td><?php echo htmlspecialchars($r['name']); ?></td>
                <td><?php echo ucfirst(htmlspecialchars($r['role'])); ?></td>
                <td>₱<?php echo number_format($r['amount'], 2); ?></td>
                <td>
                    <?php if (!empty($r['platform_fee']) && $r['platform_fee'] > 0): ?>
                    <span class="fee-badge">₱<?php echo number_format($r['platform_fee'], 2); ?></span>
                    <?php else: ?>
                    <span style="color:#A3ACAE;font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($r['net_amount']) && $r['net_amount'] > 0): ?>
                    ₱<?php echo number_format($r['net_amount'], 2); ?>
                    <?php else: ?>
                    <span style="color:#A3ACAE;font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
                <td><span class="status-badge status-<?php echo htmlspecialchars($r['status']); ?>"><?php echo ucfirst(htmlspecialchars($r['status'])); ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</div>

<script src="../../assets/js/main.js"></script>
<script>
// Revenue trend chart
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_revenue, 'month')); ?>,
        datasets: [{
            label: 'Gross Revenue',
            data: <?php echo json_encode(array_column($monthly_revenue, 'total')); ?>,
            borderColor: '#6CA2D5',
            backgroundColor: 'rgba(108, 162, 213, 0.1)',
            tension: 0.4, fill: true,
            pointBackgroundColor: '#1A1A47', pointRadius: 5
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(148, 163, 184, 0.22)' },
                ticks: { color: '#6b7280', font: { size: 11 } }
            },
            x: {
                grid: { display: false },
                ticks: { color: '#6b7280', font: { size: 11 } }
            }
        }
    }
});

// Platform fees chart
new Chart(document.getElementById('feesChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($monthly_fees, 'month')); ?>,
        datasets: [{
            label: 'Platform Fees',
            data: <?php echo json_encode(array_column($monthly_fees, 'total')); ?>,
            backgroundColor: 'rgba(217,119,6,0.75)',
            borderColor: '#d97706',
            borderWidth: 1.5,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(148, 163, 184, 0.22)' },
                ticks: { color: '#6b7280', font: { size: 11 } }
            },
            x: {
                grid: { display: false },
                ticks: { color: '#6b7280', font: { size: 11 } }
            }
        }
    }
});

// Distribution pie chart
new Chart(document.getElementById('distributionChart'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($type_distribution, 'type')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($type_distribution, 'count')); ?>,
            backgroundColor: ['#6CA2D5', '#1A1A47', '#5C748C', '#344F5B'],
            borderWidth: 2, borderColor: '#fff'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>
</body>
</html>
