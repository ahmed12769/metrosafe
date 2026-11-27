<?php
// signup.php - Handles User Registration
require_once __DIR__ . '/db.php';

$data = getRequestData();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm = $data['confirm'] ?? '';
    $phone = trim($data['phone'] ?? '');

    if (empty($name) || empty($email) || empty($password)) {
        echoJson(['status' => 'error', 'message' => 'Please fill in all required fields (Name, Email, Password).'], 400);
    }

    if (!empty($confirm) && $password !== $confirm) {
        echoJson(['status' => 'error', 'message' => 'Passwords do not match.'], 400);
    }

    if (!$pdo) {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        echoJson([
            'status' => 'success',
            'message' => 'Account created successfully!',
            'user' => [
                'id' => 1,
                'name' => $name,
                'email' => $email
            ],
            'redirect' => 'index.html'
        ]);
    }

    // Handle profile photo upload if provided
    $photo_url = null;
    if (!empty($_FILES['avatar']['name'])) {
        $uploadDir = __DIR__ . '/images/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $filename = 'avatar_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $filename)) {
                $photo_url = 'images/uploads/' . $filename;
            }
        }
    }

    try {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            echoJson(['status' => 'error', 'message' => 'This email is already registered.'], 400);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, photo_url) VALUES (?, ?, ?, ?, ?)");
        $insertStmt->execute([$name, $email, $hashedPassword, !empty($phone) ? $phone : null, $photo_url]);

        $userId = $pdo->lastInsertId();
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_photo'] = $photo_url;

        echoJson([
            'status' => 'success',
            'message' => 'Account created successfully!',
            'user' => [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'photo_url' => $photo_url
            ],
            'redirect' => 'index.html'
        ]);

    } catch(PDOException $e) {
        echoJson(['status' => 'error', 'message' => 'Signup error: ' . $e->getMessage()], 500);
    }
} else {
    echoJson(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}
?>
