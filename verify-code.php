<?php
// verify-code.php - Verifies 6-digit OTP Code
require_once __DIR__ . '/db.php';

$data = getRequestData();
$code = trim($data['code'] ?? '');
$email = $_SESSION['reset_email'] ?? trim($data['email'] ?? '');

if (empty($code)) {
    echoJson(['status' => 'error', 'message' => 'Please enter the 6-digit verification code.'], 400);
}

try {
    $matched = false;

    // Check session first
    if (isset($_SESSION['reset_code']) && $_SESSION['reset_code'] === $code) {
        $matched = true;
    }

    // Check database
    if (!$matched && !empty($email) && $pdo) {
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND code = ? AND created_at >= NOW() - INTERVAL 30 MINUTE ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email, $code]);
        if ($stmt->fetch()) {
            $matched = true;
        }
    }

    if ($matched) {
        $_SESSION['verified_reset_email'] = $email;
        echoJson([
            'status' => 'success',
            'message' => 'Code verified successfully!',
            'redirect' => 'new-password.html'
        ]);
    } else {
        echoJson([
            'status' => 'error',
            'message' => 'Invalid or expired verification code.'
        ], 400);
    }
} catch (PDOException $e) {
    echoJson(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>

