<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login/login.php");
    exit();
}
$user_name = $_SESSION['name'];

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfRequestIsValid()) {
        http_response_code(403);
        jsonResponse(false, 'Your session token expired. Refresh the page and try again.');
    }
    ob_start();

    $action = $_POST['action'] ?? '';

    if ($action === 'replace_document') {
        $vendorId = filter_input(INPUT_POST, 'vendor_id', FILTER_VALIDATE_INT);
        $upload = $_FILES['verification_doc'] ?? null;
        if (!$vendorId || !$upload || $upload['error'] !== UPLOAD_ERR_OK) {
            ob_end_clean();
            jsonResponse(false, 'Choose a document to upload.');
        }
        if ($upload['size'] > 5 * 1024 * 1024) {
            ob_end_clean();
            jsonResponse(false, 'The document must be no larger than 5 MB.');
        }

        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        $allowedMimes = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($upload['tmp_name']);
        if (!isset($allowedMimes[$extension]) || !in_array($mime, $allowedMimes[$extension], true)) {
            ob_end_clean();
            jsonResponse(false, 'Upload a valid PDF, JPG, or PNG document.');
        }

        $vendorCheck = $conn->prepare('SELECT vendor_id FROM vendors WHERE vendor_id = ?');
        $vendorCheck->bind_param('i', $vendorId);
        $vendorCheck->execute();
        $vendorExists = fetchOne($vendorCheck);
        $vendorCheck->close();
        if (!$vendorExists) {
            ob_end_clean();
            jsonResponse(false, 'Vendor not found.');
        }

        $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'vendor_documents';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            ob_end_clean();
            jsonResponse(false, 'The upload directory could not be created.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $absolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        $relativePath = 'uploads/vendor_documents/' . $fileName;
        if (!move_uploaded_file($upload['tmp_name'], $absolutePath)) {
            ob_end_clean();
            jsonResponse(false, 'The document could not be saved.');
        }

        $stmt = $conn->prepare('UPDATE vendors SET verification_doc = ? WHERE vendor_id = ?');
        $stmt->bind_param('si', $relativePath, $vendorId);
        if (!$stmt->execute()) {
            $stmt->close();
            @unlink($absolutePath);
            ob_end_clean();
            jsonResponse(false, 'The document path could not be updated.');
        }
        $stmt->close();
        logActivity($conn, (int)$_SESSION['user_id'], "Replaced verification document for vendor ID: {$vendorId}");
        ob_end_clean();
        jsonResponse(true, 'Verification document replaced successfully.');
    }

    if ($action === 'delete') {
        $vid = intval($_POST['id']);

        // Get the user_id linked to this vendor
        $stmt = $conn->prepare("SELECT user_id FROM vendors WHERE vendor_id = ?");
        $stmt->bind_param("i", $vid);
        $stmt->execute();
        $row = fetchOne($stmt);
        $stmt->close();

        if ($row) {
            $uid = intval($row['user_id']);

            // Disable FK checks so we can delete in any order
            $conn->query("SET FOREIGN_KEY_CHECKS = 0");

            // Delete all related data
            $tables = [
                "DELETE FROM activity_logs  WHERE user_id = $uid",
                "DELETE FROM balances       WHERE user_id = $uid",
                "DELETE FROM vendors        WHERE vendor_id = $vid",
                "DELETE FROM students       WHERE user_id = $uid",
                "DELETE FROM cashiers       WHERE user_id = $uid",
                "DELETE FROM users          WHERE user_id = $uid",
            ];
            foreach ($tables as $sql) {
                $conn->query($sql);
            }

            $conn->query("SET FOREIGN_KEY_CHECKS = 1");

            logActivity($conn, $_SESSION['user_id'], "Deleted vendor ID: {$vid}");
            ob_end_clean();
            jsonResponse(true, 'Vendor deleted successfully');
        } else {
            ob_end_clean();
            jsonResponse(false, 'Vendor not found');
        }
    }

    if ($action === 'toggle_status') {
        $stmt = $conn->prepare("SELECT status FROM vendors WHERE vendor_id = ?");
        $stmt->bind_param("i", $_POST['id']);
        $stmt->execute();
        $row = fetchOne($stmt);
        $stmt->close();

        if (!$row) {
            ob_end_clean();
            jsonResponse(false, 'Vendor not found');
        }

        $current    = $row['status'];
        $new_status = $current === 'active' ? 'suspended' : 'active';

        $stmt = $conn->prepare("UPDATE vendors SET status = ? WHERE vendor_id = ?");
        $stmt->bind_param("si", $new_status, $_POST['id']);
        $stmt->execute();
        $stmt->close();

        logActivity($conn, $_SESSION['user_id'], "Changed vendor {$_POST['id']} to {$new_status}");
        ob_end_clean();
        jsonResponse(true, "Vendor status changed to {$new_status}");
    }

    if ($action === 'save') {
        $business_name = $_POST['business_name'] ?? '';
        $category      = $_POST['category']      ?? '';
        $status        = $_POST['status']        ?? 'pending';

        $stmt = $conn->prepare("UPDATE vendors SET business_name = ?, category = ?, status = ? WHERE vendor_id = ?");
        $stmt->bind_param("sssi", $business_name, $category, $status, $_POST['vendor_id']);
        $stmt->execute();
        $stmt->close();

        if ($status === 'active') {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = (SELECT user_id FROM vendors WHERE vendor_id = ?)");
            $stmt->bind_param("i", $_POST['vendor_id']);
            $stmt->execute();
            $stmt->close();
        }

        logActivity($conn, $_SESSION['user_id'], "Updated vendor ID: {$_POST['vendor_id']} to status: {$status}");
        ob_end_clean();
        jsonResponse(true, 'Vendor updated');
    }

    ob_end_clean();
    jsonResponse(false, 'Unknown action');
}

$result = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending FROM vendors");
$stats  = $result->fetch_assoc();
$result->free();

$search = $_GET['search'] ?? '';
$sql    = "SELECT v.*, u.name as owner_name FROM vendors v JOIN users u ON v.user_id = u.user_id WHERE 1=1";
$params = [];
$types  = "";
if ($search) {
    $sql     .= " AND (v.business_name LIKE ? OR u.name LIKE ? OR v.category LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $types   .= "sss";
}
$sql .= " ORDER BY v.vendor_id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$vendors = fetchAll($stmt);
$stmt->close();

$script_dir   = dirname($_SERVER['SCRIPT_NAME']);
$project_root = rtrim(dirname(dirname($script_dir)), '/\\') . '/';
$server_name  = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
$base_url     = (isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http')
              . '://' . $server_name . $project_root;

if (!function_exists('buildDocUrl')) {
    function buildDocUrl(string $stored, string $base): string {
        if (str_starts_with($stored, 'http://') || str_starts_with($stored, 'https://')) {
            return $stored;
        }
        $stored = ltrim($stored, '/\\');
        return $base . $stored;
    }
}
?>
