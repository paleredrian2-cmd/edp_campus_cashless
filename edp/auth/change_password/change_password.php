<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
if (empty($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit();
}
if ((int) ($_SESSION['first_login'] ?? 0) !== 1) {
    $paths = [
        'admin' => '../../admin/dashboard/dashboard_admin.php',
        'cashier' => '../../cashier/dashboard/dashboard_cashier.php',
        'student' => '../../student/dashboard_student/dashboard_student.php',
        'vendor' => '../../vendor/dashboard_vendor/dashboard_vendor.php',
    ];
    header('Location: ' . ($paths[$_SESSION['role'] ?? ''] ?? '../login/login.php'));
    exit();
}
$csrfToken = $_SESSION['change_password_csrf'] ??= bin2hex(random_bytes(32));
$errorMessages = [
    'weak' => 'Use at least 8 characters, including an uppercase letter, a lowercase letter, a number, and a symbol.',
    'mismatch' => 'The new passwords do not match.',
    'invalid' => 'The password form expired. Refresh this page and try again.',
];
$errorKey = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$error = $errorMessages[$errorKey] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Your Password - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<main class="auth-container">
    <section class="auth-box">
        <div class="auth-logo">
            <i class="fas fa-key"></i>
            <h1>Set Your Password</h1>
            <p>Choose a new password to finish setting up your account.</p>
        </div>
        <?php if ($error !== ''): ?>
            <p class="toast error" role="alert"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="post" action="change_password_process.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="form-group">
                <label for="new_password">New password</label>
                <input id="new_password" name="new_password" type="password" class="form-control" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}" title="Use at least 8 characters, including an uppercase letter, a lowercase letter, a number, and a symbol." autocomplete="new-password" required>
                <small class="field-hint">Use at least 8 characters with an uppercase letter, a lowercase letter, a number, and a symbol.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%;">Save Password</button>
        </form>
    </section>
</main>
</body>
</html>
