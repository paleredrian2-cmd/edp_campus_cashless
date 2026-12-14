<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

function signupRedirect(bool $success, string $message): void
{
    $_SESSION['vendor_signup_message'] = ['success' => $success, 'text' => $message];
    header('Location: signup.php');
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: signup.php');
    exit();
}

$sessionToken = (string) ($_SESSION['vendor_signup_csrf'] ?? '');
$postedToken = (string) ($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    signupRedirect(false, 'This form expired. Refresh the page and try again.');
}

$firstName = trim((string) ($_POST['first_name'] ?? ''));
$lastName = trim((string) ($_POST['last_name'] ?? ''));
$name = trim($firstName . ' ' . $lastName);
$email = trim((string) ($_POST['email'] ?? ''));
$businessName = trim((string) ($_POST['business_name'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$allowedCategories = ['Food & Drinks', 'Snacks & Beverages', 'School Supplies', 'Services', 'Clothing & Accessories', 'Others'];

if ($firstName === '' || strlen($firstName) > 50 || $lastName === '' || strlen($lastName) > 50 || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    signupRedirect(false, 'Enter your first name, last name, and a valid email address.');
}
if ($businessName === '' || strlen($businessName) > 150 || ($category !== '' && !in_array($category, $allowedCategories, true))) {
    signupRedirect(false, 'Enter a valid business name and category.');
}
if (strlen($password) < 8) {
    signupRedirect(false, 'Password must be at least 8 characters long.');
}
if (!hash_equals($password, $confirmPassword)) {
    signupRedirect(false, 'The passwords do not match.');
}
if (($_POST['agree_terms'] ?? '') !== '1') {
    signupRedirect(false, 'Please agree to the Terms of Service and Privacy Policy.');
}

$relativeDocumentPath = null;
$absoluteDocumentPath = null;
$upload = $_FILES['verification_doc'] ?? null;
if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) {
    signupRedirect(false, 'Upload your business verification document.');
}
if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
    signupRedirect(false, 'The verification document must be no larger than 5 MB.');
}

$extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
$allowedMimes = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($upload['tmp_name']);
if (!isset($allowedMimes[$extension]) || !in_array($mimeType, $allowedMimes[$extension], true)) {
    signupRedirect(false, 'Upload a valid PDF, JPG, or PNG verification document.');
}

 $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'vendor_documents';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
    signupRedirect(false, 'Document upload is temporarily unavailable. Please try again later.');
}
$fileName = bin2hex(random_bytes(16)) . '.' . $extension;
$absoluteDocumentPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
$relativeDocumentPath = 'uploads/vendor_documents/' . $fileName;
if (!move_uploaded_file($upload['tmp_name'], $absoluteDocumentPath)) {
    signupRedirect(false, 'The verification document could not be uploaded. Please try again.');
}

try {
    $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $existingUser = fetchOne($stmt);
    $stmt->close();
    if ($existingUser) {
        if ($absoluteDocumentPath && is_file($absoluteDocumentPath)) {
            unlink($absoluteDocumentPath);
        }
        signupRedirect(false, 'An account already uses that email address.');
    }

    $conn->begin_transaction();
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, temp_password, first_login, role, status) VALUES (?, ?, ?, NULL, 0, 'vendor', 'inactive')");
    $stmt->bind_param('sss', $name, $email, $passwordHash);
    $stmt->execute();
    $userId = (int) $conn->insert_id;
    $stmt->close();

    $vendorStatus = 'pending';
    $stmt = $conn->prepare('INSERT INTO vendors (user_id, business_name, category, verification_doc, status, qr_token) VALUES (?, ?, ?, ?, ?, NULL)');
    $stmt->bind_param('issss', $userId, $businessName, $category, $relativeDocumentPath, $vendorStatus);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare('INSERT INTO balances (user_id, current_balance) VALUES (?, 0.00)');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    if ($absoluteDocumentPath && is_file($absoluteDocumentPath)) {
        unlink($absoluteDocumentPath);
    }
    signupRedirect(false, 'Could not create the vendor application. Check that the email is unused and try again.');
}

unset($_SESSION['vendor_signup_csrf']);
signupRedirect(true, 'Vendor application submitted. You can sign in after an administrator approves it.');
