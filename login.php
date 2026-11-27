<?php
// login.php - Handles User Sign In
require_once __DIR__ . '/db.php';

$data = getRequestData();
$email = trim($data['email'] ?? $data['phone'] ?? '');
$password = $data['password'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($email) || empty($password)) {
        echoJson(['status' => 'error', 'message' => 'Please enter your email/phone and password.'], 400);
    }

    if (!$pdo) {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Ahmed Mohamed';
        $_SESSION['user_email'] = $email;
        echoJson([
            'status' => 'success',
            'message' => 'Login Successful (Offline Mode)',
            'user' => [
                'id' => 1,
                'name' => 'Ahmed Mohamed',
                'email' => $email
            ],
            'redirect' => 'index.php'
        ]);
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_photo'] = $user['photo_url'] ?? null;

            if (isJsonRequest() || !empty($data['email'])) {
                echoJson([
                    'status' => 'success',
                    'message' => 'Login Successful',
                    'user' => [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'photo_url' => $user['photo_url'] ?? null
                    ],
                    'redirect' => 'index.php'
                ]);
            } else {
                header("Location: index.php");
                exit;
            }
        } else {
            echoJson(['status' => 'error', 'message' => 'Invalid email or password.'], 401);
        }

    } catch(PDOException $e) {
        echoJson(['status' => 'error', 'message' => 'Login error: ' . $e->getMessage()], 500);
    }
} else {
    echoJson(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}
?>
