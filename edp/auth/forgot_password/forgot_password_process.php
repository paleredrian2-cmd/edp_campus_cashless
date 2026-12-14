<?php
require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
require_once dirname(__DIR__, 2) . '/db.php';

$step = '1';
$error = '';
$success = '';
$resetToken = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$validToken = preg_match('/^[a-f0-9]{64}$/i', $resetToken) === 1;
$resetRecord = null;

if ($validToken) {
    $tokenHash = hash('sha256', $resetToken);
    $stmt = $conn->prepare('SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $resetRecord = fetchOne($stmt);
        $stmt->close();
    }
    if ($resetRecord) {
        $step = '3';
    } elseif (isset($_GET['token']) || (($_POST['action'] ?? '') === 'reset_password')) {
        $error = 'This reset link is invalid or has expired. Request a new link.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrfRequestIsValid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'request_reset') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 100) {
            $windowStart = intdiv(time(), 3600) * 3600;
            $ipKey = hash('sha256', 'password-reset-ip:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            $rate = $conn->prepare('INSERT INTO login_attempts (attempt_key, window_start, attempts) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE attempts = attempts + 1');
            if ($rate) {
                $rate->bind_param('si', $ipKey, $windowStart);
                $rate->execute();
                $rate->close();

                $rate = $conn->prepare('SELECT attempts FROM login_attempts WHERE attempt_key = ? AND window_start = ? LIMIT 1');
                $rate->bind_param('si', $ipKey, $windowStart);
                $rate->execute();
                $attemptCount = (int) (fetchOne($rate)['attempts'] ?? 0);
                $rate->close();

                if ($attemptCount <= 5) {
                    $stmt = $conn->prepare("SELECT user_id, name FROM users WHERE email = ? AND status = 'active' LIMIT 1");
                    $stmt->bind_param('s', $email);
                    $stmt->execute();
                    $user = fetchOne($stmt);
                    $stmt->close();

                    if ($user) {
                        $baseUrl = rtrim((string) (getenv('EDP_BASE_URL') ?: ''), '/');
                        if ($baseUrl === '') {
                            $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/edp/auth/forgot_password/forgot_password.php'));
                            $appPath = dirname(dirname(dirname($scriptName)));
                            $appPath = $appPath === '/' || $appPath === '.' ? '' : rtrim($appPath, '/');
                            $scheme = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
                            $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
                            $baseUrl = $scheme . '://' . $host . $appPath;
                        }

                        if (filter_var($baseUrl, FILTER_VALIDATE_URL)) {
                            $plainToken = bin2hex(random_bytes(32));
                            $storedToken = hash('sha256', $plainToken);
                            $expiresAt = date('Y-m-d H:i:s', time() + 1800);
                            $conn->begin_transaction();
                            try {
                                $stmt = $conn->prepare('DELETE FROM password_resets WHERE email = ?');
                                $stmt->bind_param('s', $email);
                                $stmt->execute();
                                $stmt->close();

                                $stmt = $conn->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
                                $stmt->bind_param('sss', $email, $storedToken, $expiresAt);
                                $stmt->execute();
                                $stmt->close();
                                $conn->commit();

                                $resetUrl = $baseUrl . '/auth/forgot_password/forgot_password.php?token=' . rawurlencode($plainToken);
                                $safeName = htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8');
                                $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
                                $body = "<h2>Password reset</h2><p>Hello {$safeName},</p>
                                    <p>Use the link below to choose a new password. It expires in 30 minutes and works once.</p>
                                    <p><a href=\"{$safeUrl}\">Reset password</a></p>
                                    <p>If you did not request this, ignore this email.</p>";

                                if (!sendEmail($email, 'Reset your Campus Cashless password', $body)) {
                                    $stmt = $conn->prepare('DELETE FROM password_resets WHERE email = ?');
                                    $stmt->bind_param('s', $email);
                                    $stmt->execute();
                                    $stmt->close();
                                }
                            } catch (Throwable $exception) {
                                $conn->rollback();
                                error_log('Password reset email preparation failed: ' . $exception->getMessage());
                            }
                        } else {
                            error_log('Password reset link could not be built from the application URL.');
                        }
                    }
                }
            } else {
                error_log('Password reset rate-limit check failed: ' . $conn->error);
            }
        }

        $success = 'If that email belongs to an active account, reset instructions will be sent.';
    } elseif (($_POST['action'] ?? '') === 'reset_password') {
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        if (!$validToken || !$resetRecord) {
            $step = '1';
            $error = 'This reset link is invalid or has expired. Request a new link.';
        } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $step = '3';
            $error = 'Use a password between 8 and 72 bytes long.';
        } elseif (!hash_equals($newPassword, $confirmPassword)) {
            $step = '3';
            $error = 'The passwords do not match.';
        } else {
            $tokenHash = hash('sha256', $resetToken);
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT pr.email, u.user_id FROM password_resets pr JOIN users u ON u.email = pr.email WHERE pr.token = ? AND pr.expires_at > NOW() AND u.status = 'active' LIMIT 1 FOR UPDATE");
                $stmt->bind_param('s', $tokenHash);
                $stmt->execute();
                $record = fetchOne($stmt);
                $stmt->close();

                if (!$record) {
                    $conn->rollback();
                    $step = '1';
                    $error = 'This reset link is invalid or has expired. Request a new link.';
                } else {
                    $userId = (int) $record['user_id'];
                    $email = (string) $record['email'];
                    $stmt = $conn->prepare('UPDATE users SET password = ?, temp_password = NULL, first_login = 0 WHERE user_id = ?');
                    $stmt->bind_param('si', $passwordHash, $userId);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare('DELETE FROM password_resets WHERE email = ?');
                    $stmt->bind_param('s', $email);
                    $stmt->execute();
                    $stmt->close();
                    $conn->commit();
                    logActivity($conn, $userId, 'Password reset using email link');
                    $step = '1';
                    $success = 'Password updated. You can now sign in.';
                }
            } catch (Throwable $exception) {
                $conn->rollback();
                error_log('Password reset completion failed: ' . $exception->getMessage());
                $step = '1';
                $error = 'Could not update the password. Request a new reset link and try again.';
            }
        }
    }
}
