<?php
// check-auth.php - Checks Current User Authentication Status
require_once __DIR__ . '/db.php';

if (isset($_SESSION['user_name'])) {
    echoJson([
        'status' => 'success',
        'logged_in' => true,
        'user' => [
            'id' => $_SESSION['user_id'] ?? null,
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'] ?? '',
            'photo_url' => $_SESSION['user_photo'] ?? null
        ]
    ]);
} else {
    echoJson([
        'status' => 'success',
        'logged_in' => false
    ]);
}
?>

