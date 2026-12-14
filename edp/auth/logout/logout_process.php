<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/session_bootstrap.php';
}
require_once __DIR__ . '/../../db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	header('Location: logout.php');
	exit();
}

if (!csrfRequestIsValid()) {
    http_response_code(403);
    exit('Invalid session token. Refresh and try again.');
}

if (isset($_SESSION['user_id']) && function_exists('logActivity')) {
	logActivity($conn, $_SESSION['user_id'], 'User logged out');
}

session_unset();
session_destroy();

header('Location: ../login/login.php');
exit();
