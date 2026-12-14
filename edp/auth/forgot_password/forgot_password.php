<?php
require_once __DIR__ . '/forgot_password_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Forgot Password - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-box" style="max-width:450px;">
            <div class="auth-logo">
                <i class="fas fa-key"></i>
                <h1><?php echo $step === '3' ? 'Choose a new password' : 'Forgot Password'; ?></h1>
                <?php if ($step !== '3'): ?><p>Enter your account email to request a reset link.</p><?php endif; ?>
            </div>

            <?php if ($error !== ''): ?>
                <div class="error-msg" role="alert"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="toast success" role="status" style="margin-bottom:20px;display:flex;"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($step === '3'): ?>
                <form method="POST" action="forgot_password.php?token=<?php echo rawurlencode($resetToken); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="reset_password">
                    <div class="form-group">
                        <label for="new_password">New password</label>
                        <input id="new_password" class="form-control" type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm new password</label>
                        <input id="confirm_password" class="form-control" type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-save"></i> Reset Password</button>
                </form>
            <?php else: ?>
                <form method="POST" action="forgot_password.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="request_reset">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input id="email" type="email" name="email" class="form-control" maxlength="100" autocomplete="email" placeholder="Enter your registered email" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-arrow-right"></i> Send Reset Link</button>
                </form>
            <?php endif; ?>

            <div class="auth-footer"><a href="../login/login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></div>
        </section>
    </main>
</body>
</html>
