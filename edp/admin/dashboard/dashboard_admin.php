<?php
require_once __DIR__ . '/dashboard_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="admin-dashboard-page">
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="user-profile">
                <div class="user-avatar"><?php echo htmlspecialchars($adminInitial); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($adminName); ?></div>
                <div class="user-role">Admin</div>
            </div>
            <nav class="nav-menu" aria-label="Admin navigation">
                <a class="nav-item active" href="dashboard_admin.php"><i class="fas fa-house"></i><span>Dashboard</span></a>
                <a class="nav-item" href="../manage_user/manage_users.php"><i class="fas fa-users"></i><span>Manage Users</span></a>
                <a class="nav-item" href="../monitor_transaction/monitor_trasactions.php"><i class="fas fa-right-left"></i><span>Monitor Transactions</span></a>
                <a class="nav-item" href="../manage_vendor/manage_vendor.php"><i class="fas fa-store"></i><span>Manage Vendors</span></a>
                <a class="nav-item" href="../generate_report/generate_report.php"><i class="fas fa-chart-column"></i><span>Generate Reports</span></a>
                <a class="nav-item" href="../active_log/activity_log.php"><i class="fas fa-clock-rotate-left"></i><span>Activity Log</span></a>
            </nav>
            <a class="logout-btn" href="../../auth/logout/logout.php"><i class="fas fa-right-from-bracket"></i><span>Log Out</span></a>
        </aside>

        <main class="main-content">
            <header class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <time datetime="<?php echo date('Y-m-d'); ?>"><?php echo htmlspecialchars($today); ?></time>
            </header>

            <section class="balance-card dashboard-revenue" aria-label="All-time platform revenue">
                <div class="revenue-heading"><span class="revenue-icon"><i class="fas fa-coins"></i></span><div><h2>All-Time Platform Revenue <small>(1% Fee)</small></h2><strong>P<?php echo number_format($platformFees['all_time'], 2); ?></strong><p>Includes historical payment fees and vendor cash-out fees</p></div></div>
                <div class="revenue-summary"><div><strong>P<?php echo number_format($platformFees['today'], 2); ?></strong><small>Today</small></div><div><strong>P<?php echo number_format($platformFees['this_month'], 2); ?></strong><small>This Month</small></div><button class="btn btn-report" type="button" onclick="window.location.href='../generate_report/generate_report.php'"><i class="fas fa-file-lines"></i> Full Report</button></div>
            </section>

            <section class="stats-grid dashboard-stats" aria-label="Platform summary">
                <?php foreach ($metrics as $metric): ?>
                    <article class="stat-card <?php echo $metric['class']; ?>"><div class="stat-label"><i class="fas <?php echo $metric['icon']; ?>"></i><?php echo htmlspecialchars($metric['label']); ?></div><div class="stat-value"><?php echo htmlspecialchars($metric['value']); ?></div></article>
                <?php endforeach; ?>
            </section>

            <section class="dashboard-charts">
                <article class="content-card chart-card"><h2 class="card-title">Daily Transactions <span>(Last 7 Days)</span></h2><div class="chart-wrap"><canvas id="dailyTransactions" aria-label="Daily transactions chart"></canvas></div></article>
                <article class="content-card chart-card"><h2 class="card-title">Transaction Types Distribution</h2><div class="chart-wrap"><canvas id="transactionTypes" aria-label="Transaction types distribution chart"></canvas></div></article>
            </section>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        const chartFont = { family: "'Segoe UI', sans-serif" };
        new Chart(document.getElementById('dailyTransactions'), { type: 'line', data: { labels: <?php echo json_encode($dailyChartLabels); ?>, datasets: [{ data: <?php echo json_encode($dailyChartCounts); ?>, borderColor: '#6ca2d5', backgroundColor: 'rgba(108,162,213,.12)', fill: true, tension: .35, pointRadius: 3 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
        new Chart(document.getElementById('transactionTypes'), { type: 'bar', data: { labels: <?php echo json_encode($typeChartLabels); ?>, datasets: [{ data: <?php echo json_encode($typeChartCounts); ?>, backgroundColor: ['#6ca2d5', '#1a1a47', '#5c748c'], borderRadius: 6, barPercentage: .65 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    </script>
</body>
</html>
