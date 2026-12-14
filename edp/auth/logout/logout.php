<?php
require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
require_once dirname(__DIR__, 2) . '/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit();
}
$dashboardPaths = [
    'admin' => '../../admin/dashboard/dashboard_admin.php',
    'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
    'student' => '../../student/dashboard_student/dashboard_student.php',
    'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
];
$returnDashboard = $dashboardPaths[$_SESSION['role'] ?? ''] ?? '../login/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Out - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-box logout-confirmation" aria-labelledby="logout-title">
            <div class="auth-logo">
                <i class="fas fa-right-from-bracket"></i>
                <h1 id="logout-title">Log out?</h1>
                <p>Your Campus Cashless session will be ended.</p>
            </div>
            <form id="logout-form" method="POST" action="logout_process.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <button id="logout-submit" class="btn btn-primary" type="submit"><i class="fas fa-right-from-bracket"></i> Confirm Log Out</button>
                <a class="btn btn-secondary logout-cancel" href="<?php echo htmlspecialchars($returnDashboard, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-arrow-left"></i> Return to Dashboard</a>
            </form>
        </section>
    </main>
    <script>
        document.getElementById('logout-form').addEventListener('submit', function () {
            const button = document.getElementById('logout-submit');
            button.disabled = true;
            button.innerHTML = '<span class="login-loader" aria-hidden="true"></span> Logging Out...';
        });
    </script>
</body>
</html>
