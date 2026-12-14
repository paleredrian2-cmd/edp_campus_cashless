<?php
require_once __DIR__ . '/active_log_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>"><title>Activity Log</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script></head>
<body>
<div class="dashboard-wrapper">
<aside class="sidebar">
<div class="user-profile"><div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div><div class="user-name"><?php echo htmlspecialchars($user_name); ?></div><div class="user-role">Admin</div></div>
<nav class="nav-menu">
<a href="../dashboard/dashboard_admin.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
<a href="../manage_user/manage_users.php" class="nav-item"><i class="fas fa-users"></i> Manage Users</a>
<a href="../monitor_transaction/monitor_trasactions.php" class="nav-item"><i class="fas fa-exchange-alt"></i> Monitor Transactions</a>
<a href="../manage_vendor/manage_vendor.php" class="nav-item"><i class="fas fa-store"></i> Manage Vendors</a>
<a href="../generate_report/generate_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Generate Reports</a>
<a href="activity_log.php" class="nav-item active"><i class="fas fa-history"></i> Activity Log</a>
</nav>
<button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'"><i class="fas fa-sign-out-alt"></i> Log Out</button>
</aside>
<main class="main-content">
<div class="page-header"><h1 class="page-title">Activity Log</h1></div>
<div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
<div class="stat-card"><div class="stat-label">Users</div><div class="stat-value"><?php echo $activity_stats['user_count'] ?? 0; ?></div></div>
<div class="stat-card"><div class="stat-label">Admin</div><div class="stat-value"><?php echo $activity_stats['admin_count'] ?? 0; ?></div></div>
</div>
<div class="content-card">
<div class="search-filter-bar">
<div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search activity logs..."></div>
<select class="filter-select" id="filterSelect" onchange="applyFilter()">
<option value="">All Activities</option>
<option value="users" <?php echo $filter === 'users' ? 'selected' : ''; ?>>Users Only</option>
<option value="admin" <?php echo $filter === 'admin' ? 'selected' : ''; ?>>Admin Only</option>
</select>
</div>
<table class="data-table" id="logsTable">
<thead><tr><th>ID</th><th>User</th><th>Role</th><th>Action</th><th>Date</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($logs as $log): ?>
<tr data-id="<?php echo $log['log_id']; ?>">
<td><?php echo $log['log_id']; ?></td>
<td><?php echo htmlspecialchars($log['name']); ?></td>
<td><?php echo ucfirst($log['role']); ?></td>
<td><?php echo htmlspecialchars($log['action']); ?></td>
<td><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></td>
<td><div class="action-btns"><button class="action-btn delete" onclick="deleteLog(<?php echo $log['log_id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button></div></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</main>
</div>
<script src="../../assets/js/main.js"></script>
<script>
setupLiveSearch('searchInput', 'logsTable', [1, 3]);
function applyFilter() {
    const filter = document.getElementById('filterSelect').value;
    window.location.href = 'activity_log.php' + (filter ? '?filter=' + filter : '');
}
function deleteLog(id) {
    dispatchAppEvent('log_deleted', {
        logId: id,
        actor: 'admin'
    });

    confirmDelete('Delete Log Entry', 'Remove this activity log?', function() {
        ajaxRequest('activity_log.php', 'POST', 'action=delete&id=' + id, function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                document.querySelector('tr[data-id="' + id + '"]').style.display = 'none';
            }
        });
    });
}
</script>
</body>
</html>
