<?php
require_once __DIR__ . '/monitor_trasactions_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Monitor Transactions</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body>
<div class="dashboard-wrapper">
<aside class="sidebar">
<div class="user-profile"><div class="user-avatar"><?php echo strtoupper(substr(htmlspecialchars($user_name), 0, 1)); ?></div><div class="user-name"><?php echo htmlspecialchars($user_name); ?></div><div class="user-role">Admin</div></div>
<nav class="nav-menu">
<a href="../dashboard/dashboard_admin.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
<a href="../manage_user/manage_users.php" class="nav-item"><i class="fas fa-users"></i> Manage Users</a>
<a href="monitor_trasactions.php" class="nav-item active"><i class="fas fa-exchange-alt"></i> Monitor Transactions</a>
<a href="../manage_vendor/manage_vendor.php" class="nav-item"><i class="fas fa-store"></i> Manage Vendors</a>
<a href="../generate_report/generate_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Generate Reports</a>
<a href="../active_log/activity_log.php" class="nav-item"><i class="fas fa-history"></i> Activity Log</a>
</nav>
<button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'"><i class="fas fa-sign-out-alt"></i> Log Out</button>
</aside>
<main class="main-content">
<div class="page-header"><h1 class="page-title">Monitor Transactions</h1></div>
<div class="stats-grid">
<div class="stat-card"><div class="stat-label">Total Transactions Today</div><div class="stat-value"><?php echo htmlspecialchars($stats['today']); ?></div></div>
<div class="stat-card"><div class="stat-label">Total Cash-In</div><div class="stat-value"><?php echo htmlspecialchars($stats['cashin']); ?></div></div>
<div class="stat-card"><div class="stat-label">Total Cash-Out</div><div class="stat-value"><?php echo htmlspecialchars($stats['cashout']); ?></div></div>
<div class="stat-card"><div class="stat-label">Pending Transactions</div><div class="stat-value" style="color: #ffc107;"><?php echo htmlspecialchars($stats['pending']); ?></div></div>
</div>
<div class="content-card">
<div class="search-filter-bar"><div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search transactions..."></div></div>
<table class="data-table" id="transactionsTable">
<thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
<tbody>
<?php foreach ($transactions as $t): ?>
<tr><td><?php echo htmlspecialchars($t['transaction_id']); ?></td><td><?php echo htmlspecialchars($t['user_name']); ?></td><td><?php echo str_replace('-', ' ', htmlspecialchars($t['type'])); ?></td><td>₱<?php echo number_format($t['amount'], 2); ?></td><td><span class="status-badge status-<?php echo htmlspecialchars($t['status']); ?>"><?php echo ucfirst(htmlspecialchars($t['status'])); ?></span></td><td><?php echo date('M d, Y h:i A', strtotime($t['created_at'])); ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</main>
</div>
<script src="../../assets/js/main.js"></script>
<script>setupLiveSearch('searchInput', 'transactionsTable', [1, 2, 3]);</script>
</body>
</html>
