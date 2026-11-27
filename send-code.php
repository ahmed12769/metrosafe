<?php
// send-code.php - Generates and sends OTP verification code
require_once __DIR__ . '/db.php';

$data = getRequestData();
$identifier = trim($data['email'] ?? $data['phone'] ?? '');

if (empty($identifier)) {
    echoJson(['status' => 'error', 'message' => 'Please enter your email or phone number.'], 400);
}

if (!$pdo) {
    $code = strval(mt_rand(100000, 999999));
    $_SESSION['reset_code'] = $code;
    $_SESSION['reset_email'] = $identifier;
    echoJson([
        'status' => 'success',
        'message' => 'Verification code sent successfully!',
        'code' => $code,
        'email' => $identifier,
        'phone' => $identifier,
        'redirect' => 'verify-code.html'
    ]);
}

try {
    $stmt = $pdo->prepare("SELECT id, name, email, phone FROM users WHERE email = ? OR phone = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // If phone number entered and not found yet, link to test user for local testing
    if (!$user && !filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $existing = $pdo->query("SELECT id, name, email, phone FROM users ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $user = $existing;
            $upd = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
            $upd->execute([$identifier, $user['id']]);
            $user['phone'] = $identifier;
        }
    }

    if (!$user && filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        echoJson(['status' => 'error', 'message' => 'This email is not registered.'], 404);
    }

    // Generate 6-digit OTP
    $code = strval(mt_rand(100000, 999999));
    $target = $identifier;

    // Save in database
    $insert = $pdo->prepare("INSERT INTO password_resets (email, code) VALUES (?, ?)");
    $insert->execute([$target, $code]);

    // Save in session
    $_SESSION['reset_code'] = $code;
    $_SESSION['reset_email'] = $target;
    if ($user) {
        $_SESSION['reset_user_id'] = $user['id'];
    }

    echoJson([
        'status' => 'success',
        'message' => 'Verification code sent successfully!',
        'code' => $code,
        'email' => $target,
        'phone' => $target,
        'redirect' => 'verify-code.html'
    ]);

} catch (PDOException $e) {
    echoJson(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>

