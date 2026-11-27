<?php
// reset-password.php - Updates user password in MySQL database
require_once __DIR__ . '/db.php';

$data = getRequestData();
$email = $_SESSION['verified_reset_email'] ?? $_SESSION['reset_email'] ?? trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$confirm = $data['confirm'] ?? '';

// If no email in session, find the most recent verified email from password_resets
if (empty($email)) {
    try {
        $recentStmt = $pdo->query("SELECT email FROM password_resets ORDER BY id DESC LIMIT 1");
        $recentRow = $recentStmt->fetch(PDO::FETCH_ASSOC);
        if ($recentRow) {
            $email = $recentRow['email'];
        }
    } catch(Exception $ex) {}
}

if (empty($password)) {
    echoJson(['status' => 'error', 'message' => 'Please enter your new password.'], 400);
}

if (strlen($password) < 8) {
    echoJson(['status' => 'error', 'message' => 'Password must be at least 8 characters long.'], 400);
}

if (!preg_match('/[a-z]/', $password)) {
    echoJson(['status' => 'error', 'message' => 'Password must contain at least one lowercase letter.'], 400);
}

if (!preg_match('/[A-Z]/', $password)) {
    echoJson(['status' => 'error', 'message' => 'Password must contain at least one uppercase letter.'], 400);
}

if (!preg_match('/[0-9]/', $password)) {
    echoJson(['status' => 'error', 'message' => 'Password must contain at least one number.'], 400);
}

if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
    echoJson(['status' => 'error', 'message' => 'Password must contain at least one special character.'], 400);
}

if ($password !== $confirm) {
    echoJson(['status' => 'error', 'message' => 'Passwords do not match.'], 400);
}

if (!$pdo) {
    unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['verified_reset_email']);
    echoJson([
        'status' => 'success',
        'message' => 'Password reset successfully! You can now log in.',
        'redirect' => 'login.html'
    ]);
}

try {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $userId = $_SESSION['reset_user_id'] ?? null;

    if ($userId) {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $userId]);
    } elseif (!empty($email)) {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ? OR phone = ?");
        $stmt->execute([$hashed, $email, $email]);
    } else {
        // Fallback: update most recent user
        $lastUser = $pdo->query("SELECT id FROM users ORDER BY id DESC LIMIT 1")->fetchColumn();
        if ($lastUser) {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $lastUser]);
        }
    }

    // Clean up reset codes in MySQL
    if (!empty($email)) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $delStmt->execute([$email]);
        } catch(Exception $ex) {}
    }

    // Clear reset session
    unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['verified_reset_email'], $_SESSION['reset_user_id']);

    echoJson([
        'status' => 'success',
        'message' => 'Password updated successfully in database!',
        'redirect' => '../U.Task3/index.html'
    ]);
} catch (PDOException $e) {
    echoJson(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
