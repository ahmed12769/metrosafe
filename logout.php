<?php
// logout.php - Handles User Sign Out
require_once __DIR__ . '/db.php';

session_unset();
session_destroy();

// Allow redirect to either 'login.html' (default) or 'index.html' (home)
$redirectParam = $_GET['redirect'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

if ($redirectParam === 'home' || $redirectParam === 'index') {
    $target = (strpos($referer, '/porject-1/') !== false) ? 'porject-1/index.html?logout=success' : 'index.html?logout=success';
} else {
    // Default: Return to Login page as requested by user
    $target = (strpos($referer, '/porject-1/') !== false) ? 'porject-1/login.html?logout=success' : 'login.html?logout=success';
}

if (isJsonRequest()) {
    echoJson([
        'status' => 'success',
        'message' => 'Logged out successfully',
        'redirect' => $target
    ]);
} else {
    header("Location: " . $target);
    exit;
}
?>
