  <?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login/login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'];
  
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  AJAX HANDLERS
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        jsonResponse(false, 'Your session token expired. Refresh the page and try again.');
    }
    $action = $_POST['action'] ?? '';

    // â”€â”€ Delete (hard) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'delete') {
        $del_id = intval($_POST['id']);
        if ($del_id <= 0) { ob_clean(); jsonResponse(false, 'Invalid user ID.'); }
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $delete_sqls = [
            "DELETE FROM activity_logs  WHERE user_id = $del_id",
            "DELETE FROM balances       WHERE user_id = $del_id",
            "DELETE FROM students       WHERE user_id = $del_id",
            "DELETE FROM cashiers       WHERE user_id = $del_id",
            "DELETE FROM vendors        WHERE user_id = $del_id",
            "DELETE FROM users          WHERE user_id = $del_id",
        ];
        $error = null;
        foreach ($delete_sqls as $sql) {
            if (!$conn->query($sql)) { $error = $conn->error; break; }
        }
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        if ($error) { ob_clean(); jsonResponse(false, 'Delete failed: ' . $error); }
        logActivity($conn, $user_id, "Permanently deleted user ID: {$del_id}");
        ob_clean(); jsonResponse(true, 'User deleted successfully');
    }

    // â”€â”€ Toggle active / inactive â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'toggle_status') {
        $toggle_id = intval($_POST['id']);
        $stmt = $conn->prepare("SELECT status, role FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $toggle_id);
        $stmt->execute();
        $row = fetchOne($stmt);
        $stmt->close();
        if (!$row) { ob_clean(); jsonResponse(false, 'User not found.'); }
        $new_user_status = $row['status'] === 'active' ? 'inactive' : 'active';
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $stmt->bind_param("si", $new_user_status, $toggle_id);
        $stmt->execute();
        $stmt->close();
        if ($row['role'] === 'vendor') {
            $new_vendor_status = $new_user_status === 'active' ? 'active' : 'suspended';
            $stmt = $conn->prepare("UPDATE vendors SET status = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_vendor_status, $toggle_id);
            $stmt->execute();
            $stmt->close();
        }
        logActivity($conn, $user_id, "Changed user ID {$toggle_id} status to {$new_user_status}");
        ob_clean(); jsonResponse(true, "User status changed to {$new_user_status}");
    }

    // â”€â”€ Reset password â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'reset_password') {
        $target_id = intval($_POST['id'] ?? 0);
        if ($target_id <= 0) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Invalid user ID.', 'temp_password' => null]);
            exit;
        }
        $stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $target_id);
        $stmt->execute();
        $target_user = fetchOne($stmt);
        $stmt->close();
        if (!$target_user) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'User not found.', 'temp_password' => null]);
            exit;
        }
        $tempPassword = generateTempPassword();
        $hashedTemp   = password_hash($tempPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, temp_password = ?, first_login = 1 WHERE user_id = ?");
        $stmt->bind_param("ssi", $hashedTemp, $hashedTemp, $target_id);
        $stmt->execute();
        $stmt->close();
        $subject = "Your Campus Cashless Password Has Been Reset";
        $body    = "<h2>Password Reset</h2><p>Hello {$target_user['name']},</p>
                    <p>An admin has reset your password.</p>
                    <p><strong>New Temporary Password:</strong> {$tempPassword}</p>
                    <p>Please login and change your password immediately.</p>";
        $emailSent = sendEmail($target_user['email'], $subject, $body);
        logActivity($conn, $user_id, "Reset password for user ID: {$target_id}");
        ob_clean();
        echo json_encode([
            'success' => true,
            'message' => $emailSent ? 'Password reset and email sent.' : 'Password reset, but email sending failed. Check the XAMPP SMTP configuration.',
            'temp_password' => $tempPassword,
        ]);
        exit;
    }

    // â”€â”€ Approve vendor â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'approve_vendor') {
        $target_user_id = intval($_POST['id'] ?? 0);
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ?");
            $stmt->bind_param("i", $target_user_id);
            $stmt->execute(); $stmt->close();
            $qr_token = bin2hex(random_bytes(16));
            $stmt = $conn->prepare("UPDATE vendors SET status = 'active', qr_token = ? WHERE user_id = ?");
            $stmt->bind_param("si", $qr_token, $target_user_id);
            $stmt->execute(); $stmt->close();
            $stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $target_user_id);
            $stmt->execute();
            $vendor_user = fetchOne($stmt); $stmt->close();
            $conn->commit();
            logActivity($conn, $user_id, "Approved vendor user ID: {$target_user_id}");
            $vendorEmailSent = false;
            if ($vendor_user) {
                $subject = "Your Campus Cashless Vendor Account is Approved!";
                $safeVendorName = htmlspecialchars($vendor_user['name'], ENT_QUOTES, 'UTF-8');
                $body = "<h2>Account Approved</h2><p>Hello {$safeVendorName},</p>
                         <p>Your vendor account has been approved. You can now log in to Campus Cashless.</p>";
                $vendorEmailSent = sendEmail($vendor_user['email'], $subject, $body);
            }
            ob_clean(); jsonResponse(true, $vendorEmailSent ? 'Vendor approved and email sent.' : 'Vendor approved, but email sending failed. Check the XAMPP SMTP configuration.');
        } catch (Exception $e) {
            $conn->rollback(); ob_clean(); jsonResponse(false, 'Failed to approve vendor.');
        }
    }

    // â”€â”€ Reject vendor â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'reject_vendor') {
        $target_user_id = intval($_POST['id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Your verification documents were not accepted.');
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE user_id = ?");
            $stmt->bind_param("i", $target_user_id);
            $stmt->execute(); $stmt->close();
            $stmt = $conn->prepare("UPDATE vendors SET status = 'suspended' WHERE user_id = ?");
            $stmt->bind_param("i", $target_user_id);
            $stmt->execute(); $stmt->close();
            $stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $target_user_id);
            $stmt->execute();
            $vendor_user = fetchOne($stmt); $stmt->close();
            if ($vendor_user) {
                $subject = "Campus Cashless Vendor Application Update";
                $body    = "<h2>Application Not Approved</h2><p>Hello {$vendor_user['name']},</p>
                            <p>Unfortunately your vendor application was not approved.</p>
                            <p><strong>Reason:</strong> {$reason}</p>
                            <p>Please contact the admin for more information.</p>";
                $vendorEmailSent = sendEmail($vendor_user['email'], $subject, $body);
            } else {
                $vendorEmailSent = false;
            }
            $conn->commit();
            logActivity($conn, $user_id, "Rejected vendor user ID: {$target_user_id}. Reason: {$reason}");
            ob_clean(); jsonResponse(true, $vendorEmailSent ? 'Vendor application rejected and email sent.' : 'Vendor application rejected, but email sending failed. Check the XAMPP SMTP configuration.');
        } catch (Exception $e) {
            $conn->rollback(); ob_clean(); jsonResponse(false, 'Failed to reject vendor.');
        }
    }

    // â”€â”€ Save (create / update) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    if ($action === 'save') {
        // Accept either split first/last or legacy full name
        $first_name    = trim($_POST['first_name']    ?? '');
        $last_name     = trim($_POST['last_name']     ?? '');
        // Combine split name fields for storage in the users table.
        $name          = ($first_name !== '' && $last_name !== '')
                         ? $first_name . ' ' . $last_name
                         : trim($_POST['name'] ?? '');

        $email         = $_POST['email']         ?? '';
        $role          = $_POST['role']          ?? '';
        $status        = $_POST['status']        ?? 'active';
        $course        = $_POST['course']        ?? '';
        $year_level    = $_POST['year_level']    ?? '';
        $student_number = trim($_POST['student_number'] ?? '');
        $business_name = $_POST['business_name'] ?? '';
        $category      = $_POST['category']      ?? '';
        $edit_id       = intval($_POST['user_id'] ?? 0);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ob_clean(); jsonResponse(false, 'Enter a valid email address.');
        }
        if (!in_array($role, ['student', 'admin', 'cashier', 'vendor'], true)) {
            ob_clean(); jsonResponse(false, 'Select a valid user role.');
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            ob_clean(); jsonResponse(false, 'Select a valid account status.');
        }
        if ($role === 'student' && $student_number === '') {
            ob_clean(); jsonResponse(false, 'Enter the student ID assigned to this student.');
        }
        if ($role === 'student' && strlen($student_number) > 50) {
            ob_clean(); jsonResponse(false, 'Student ID must be 50 characters or fewer.');
        }
        if ($role === 'student') {
            $stmt = $conn->prepare('SELECT user_id FROM students WHERE student_number = ? AND user_id <> ? LIMIT 1');
            $stmt->bind_param('si', $student_number, $edit_id);
            $stmt->execute();
            $duplicateStudentId = fetchOne($stmt);
            $stmt->close();
            if ($duplicateStudentId) {
                ob_clean(); jsonResponse(false, 'That student ID is already assigned to another account.');
            }
        }

        if ($edit_id > 0) {
            $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $existing = fetchOne($stmt); $stmt->close();
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ? WHERE user_id = ?");
                $stmt->bind_param("ssssi", $name, $email, $role, $status, $edit_id);
                $stmt->execute(); $stmt->close();
                if ($role === 'student') {
                    $stmt = $conn->prepare('SELECT student_id FROM students WHERE user_id = ? LIMIT 1');
                    $stmt->bind_param('i', $edit_id);
                    $stmt->execute();
                    $studentProfile = fetchOne($stmt);
                    $stmt->close();
                    if ($studentProfile) {
                        $stmt = $conn->prepare('UPDATE students SET student_number = ?, course = ?, year_level = ? WHERE user_id = ?');
                        $stmt->bind_param('sssi', $student_number, $course, $year_level, $edit_id);
                    } else {
                        $stmt = $conn->prepare('INSERT INTO students (user_id, student_number, course, year_level) VALUES (?, ?, ?, ?)');
                        $stmt->bind_param('isss', $edit_id, $student_number, $course, $year_level);
                    }
                    $stmt->execute(); $stmt->close();
                }
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                ob_clean(); jsonResponse(false, 'Could not update the user. Check the email and student ID for duplicates.');
            }
            if (($existing['role'] ?? '') === 'vendor' || $role === 'vendor') {
                $vendor_status = $status === 'active' ? 'active' : 'suspended';
                $stmt = $conn->prepare("UPDATE vendors SET status = ? WHERE user_id = ?");
                $stmt->bind_param("si", $vendor_status, $edit_id);
                $stmt->execute(); $stmt->close();
            }
            logActivity($conn, $user_id, "Updated user ID: {$edit_id}");
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'User updated successfully', 'temp_password' => null]);
            exit;
        } else {
            $tempPassword = generateTempPassword();
            $hashedTemp   = password_hash($tempPassword, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, temp_password, first_login, role, status) VALUES (?, ?, ?, ?, 1, ?, ?)");
                $stmt->bind_param("ssssss", $name, $email, $hashedTemp, $hashedTemp, $role, $status);
                $stmt->execute();
                $new_id = $conn->insert_id; $stmt->close();
                if ($role === 'student') {
                    $stmt = $conn->prepare("INSERT INTO students (user_id, student_number, course, year_level) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("isss", $new_id, $student_number, $course, $year_level);
                    $stmt->execute(); $stmt->close();
                } elseif ($role === 'vendor') {
                    $qr_token = bin2hex(random_bytes(16));
                    $stmt = $conn->prepare("INSERT INTO vendors (user_id, business_name, category, status, qr_token) VALUES (?, ?, ?, 'active', ?)");
                    $stmt->bind_param("isss", $new_id, $business_name, $category, $qr_token);
                    $stmt->execute(); $stmt->close();
                } elseif ($role === 'cashier') {
                    $stmt = $conn->prepare("INSERT INTO cashiers (user_id) VALUES (?)");
                    $stmt->bind_param("i", $new_id);
                    $stmt->execute(); $stmt->close();
                }
                $stmt = $conn->prepare("INSERT INTO balances (user_id, current_balance) VALUES (?, 0.00)");
                $stmt->bind_param("i", $new_id);
                $stmt->execute(); $stmt->close();
                $subject = "Your Campus Cashless Account";
                $loginLabel = $role === 'student' ? 'Student ID' : 'Email';
                $loginValue = htmlspecialchars($role === 'student' ? $student_number : $email, ENT_QUOTES, 'UTF-8');
                $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                $body = "<h2>Welcome to Campus Cashless!</h2>
                         <p>Hello {$safeName},</p>
                         <p>An administrator created your account.</p>
                         <p><strong>{$loginLabel}:</strong> {$loginValue}<br>
                         <strong>Temporary Password:</strong> {$tempPassword}</p>
                         <p>Sign in with these details and set a new password.</p>";
                $conn->commit();
                $emailSent = sendEmail($email, $subject, $body);
                logActivity($conn, $user_id, "Created new {$role}: {$name}");
                ob_clean();
                if ($role === 'student') {
                    $createdMessage = $emailSent
                        ? 'Student account created. Login details were sent to the student email.'
                        : 'Student account created, but the email could not be sent. Check the SMTP configuration.';
                } else {
                    $createdMessage = $emailSent
                        ? 'User created. Temporary password sent by email.'
                        : 'User created, but the email could not be sent. Check the SMTP configuration.';
                }
                echo json_encode(['success' => true, 'message' => $createdMessage, 'temp_password' => $tempPassword]);
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage(), 'temp_password' => null]);
                exit;
            }
        }
    }

    ob_clean(); jsonResponse(false, 'Unknown action');
}

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  PAGE DATA
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$result = $conn->query("SELECT
    SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as students,
    SUM(CASE WHEN role = 'admin'   THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN role = 'cashier' THEN 1 ELSE 0 END) as cashiers,
    SUM(CASE WHEN role = 'vendor'  THEN 1 ELSE 0 END) as vendors
    FROM users");
$role_stats = $result->fetch_assoc();
$result->free();

$pv_result            = $conn->query("SELECT COUNT(*) as cnt FROM vendors WHERE status = 'pending'");
$pending_vendor_count = $pv_result->fetch_assoc()['cnt'] ?? 0;
$pv_result->free();

$pending_vendors_result = $conn->query(
    "SELECT v.vendor_id, v.user_id, v.business_name, v.category, v.status,
            v.verification_doc,
            u.name, u.email, u.created_at
     FROM vendors v
     JOIN users u ON v.user_id = u.user_id
     WHERE v.status = 'pending'
     ORDER BY u.created_at DESC"
);
$pending_vendors = $pending_vendors_result->fetch_all(MYSQLI_ASSOC);
$pending_vendors_result->free();

$server_name = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
$base_url = (isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http')
           . '://' . $server_name
           . rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))), '/\\') . '/';

$search        = $_GET['search']  ?? '';
$role_filter   = $_GET['role']    ?? '';
$status_filter = $_GET['status']  ?? '';
$tab           = $_GET['tab']     ?? 'users';

$sql    = "SELECT u.*, CASE WHEN u.role = 'student' THEN s.student_number ELSE NULL END AS student_number FROM users u LEFT JOIN students s ON s.user_id = u.user_id WHERE 1=1";
$params = [];
$types  = "";
if ($role_filter)   { $sql .= " AND u.role = ?";                     $params[] = $role_filter;       $types .= "s"; }
if ($status_filter) { $sql .= " AND u.status = ?";                   $params[] = $status_filter;     $types .= "s"; }
if ($search)        { $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR s.student_number LIKE ?)";  $params[] = "%{$search}%"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; $types .= "sss"; }
$sql .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$users = fetchAll($stmt);
$stmt->close();

if (!function_exists('buildDocUrl')) {
    function buildDocUrl(string $stored, string $base): string {
        if (str_starts_with($stored, 'http://') || str_starts_with($stored, 'https://')) return $stored;
        $stored = ltrim($stored, '/\\');
        return $base . $stored;
    }
}

// Helper: split stored "First Last" name into parts
function splitName(string $full): array {
    $parts = explode(' ', trim($full), 2);
    return [
        'first' => $parts[0] ?? '',
        'last'  => $parts[1] ?? '',
    ];
}
?>
 
