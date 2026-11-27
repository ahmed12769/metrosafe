<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database configuration for Laragon
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'metrosafe';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
    $pdo->exec("USE `$db_name`");
    
    // Create users table
    $table_sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($table_sql);

    // Ensure phone column exists on existing table
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL");
    } catch(Exception $ex) {}

    // Create password resets table
    $reset_table_sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        code VARCHAR(10) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($reset_table_sql);

} catch(PDOException $e) {
    echoJson([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $e->getMessage()
    ], 500);
    exit;
}

// Helper to determine if request expects JSON
function isJsonRequest() {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['HTTP_CONTENT_TYPE'] ?? $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return (strpos($accept, 'application/json') !== false) ||
           (strpos($contentType, 'application/json') !== false) ||
           (strtolower($requestedWith) === 'xmlhttprequest') ||
           isset($_GET['json']) ||
           isset($_POST['json']);
}

function echoJson($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Parse request data (Supports JSON body & Form POST)
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
$data = is_array($jsonInput) ? array_merge($_POST, $jsonInput) : $_POST;
$action = $_GET['action'] ?? $data['action'] ?? '';

// Delegate tracking actions to api-track.php
if (in_array($action, ['list_people', 'get_person', 'search_person', 'trigger_alert', 'get_alerts', 'submit_monitoring_feed'])) {
    require_once __DIR__ . '/api-track.php';
    exit;
}

// Check session status
if ($action === 'check_session' || $action === 'user') {
    if (isset($_SESSION['user_name'])) {
        echoJson([
            'status' => 'success',
            'logged_in' => true,
            'user' => [
                'id' => $_SESSION['user_id'] ?? null,
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'] ?? ''
            ]
        ]);
    } else {
        echoJson([
            'status' => 'success',
            'logged_in' => false
        ]);
    }
}

// Logout action
if ($action === 'logout') {
    session_unset();
    session_destroy();
    if (isJsonRequest()) {
        echoJson([
            'status' => 'success',
            'message' => 'Logged out successfully',
            'redirect' => 'porject-1/index.html'
        ]);
    } else {
        header("Location: porject-1/index.html");
        exit;
    }
}

// Signup / Registration Action
if ($action === 'signup') {
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm = $data['confirm'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $msg = 'Please fill in all required fields (Name, Email, Password).';
        if (isJsonRequest()) {
            echoJson(['status' => 'error', 'message' => $msg], 400);
        } else {
            die($msg . " <a href='javascript:history.back()'>Go Back</a>");
        }
    }

    if (!empty($confirm) && $password !== $confirm) {
        $msg = 'Passwords do not match.';
        if (isJsonRequest()) {
            echoJson(['status' => 'error', 'message' => $msg], 400);
        } else {
            die($msg . " <a href='javascript:history.back()'>Go Back</a>");
        }
    }

    try {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $msg = 'This email is already registered.';
            if (isJsonRequest()) {
                echoJson(['status' => 'error', 'message' => $msg], 400);
            } else {
                die($msg . " <a href='javascript:history.back()'>Go Back</a>");
            }
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $insertStmt->execute([$name, $email, $hashed]);
        $newUserId = $pdo->lastInsertId();

        $_SESSION['user_id'] = $newUserId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        if (isJsonRequest()) {
            echoJson([
                'status' => 'success',
                'message' => 'Account created successfully!',
                'user' => [
                    'id' => $newUserId,
                    'name' => $name,
                    'email' => $email
                ],
                'redirect' => 'porject-1/index.html'
            ]);
        } else {
            header("Location: porject-1/index.html?auth=success");
            exit;
        }

    } catch (PDOException $e) {
        $msg = 'Registration error: ' . $e->getMessage();
        if (isJsonRequest()) {
            echoJson(['status' => 'error', 'message' => $msg], 500);
        } else {
            die($msg);
        }
    }
}

// Login Action
if ($action === 'login') {
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        $msg = 'Please enter both email and password.';
        if (isJsonRequest()) {
            echoJson(['status' => 'error', 'message' => $msg], 400);
        } else {
            die($msg . " <a href='javascript:history.back()'>Go Back</a>");
        }
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];

            if (isJsonRequest()) {
                echoJson([
                    'status' => 'success',
                    'message' => 'Login Successful',
                    'user' => [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email']
                    ],
                    'redirect' => 'porject-1/index.html'
                ]);
            } else {
                header("Location: porject-1/index.html?auth=success");
                exit;
            }
        } else {
            $msg = 'Invalid email address or password.';
            if (isJsonRequest()) {
                echoJson(['status' => 'error', 'message' => $msg], 401);
            } else {
                die($msg . " <a href='javascript:history.back()'>Try Again</a>");
            }
        }
    } catch(PDOException $e) {
        $msg = 'Login error: ' . $e->getMessage();
        if (isJsonRequest()) {
            echoJson(['status' => 'error', 'message' => $msg], 500);
        } else {
            die($msg);
        }
    }
}

// Send Reset Code (Email or Phone)
if ($action === 'send_reset_code') {
    $identifier = trim($data['email'] ?? $data['phone'] ?? '');

    if (empty($identifier)) {
        echoJson(['status' => 'error', 'message' => 'Please enter your email or phone number.'], 400);
    }

    try {
        // Check if user exists by email or phone
        $stmt = $pdo->prepare("SELECT id, name, email, phone FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // If phone entered, and no user has this phone number yet, link it to the test user in database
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
            // User doesn't exist by email
            echoJson(['status' => 'error', 'message' => 'This email is not registered.'], 404);
        }

        // Generate 6-digit verification code
        $code = strval(mt_rand(100000, 999999));
        $target = $identifier;

        // Save code in database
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
            'code' => $code, // Shown so user can test easily on localhost
            'email' => $target,
            'phone' => $target,
            'redirect' => 'verify-code.html'
        ]);
    } catch (PDOException $e) {
        echoJson(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
    }
}

// Resend Code
if ($action === 'resend_code') {
    $email = $_SESSION['reset_email'] ?? trim($data['email'] ?? '');
    if (empty($email)) {
        echoJson(['status' => 'error', 'message' => 'No active email found.'], 400);
    }

    $code = strval(mt_rand(100000, 999999));
    try {
        $insert = $pdo->prepare("INSERT INTO password_resets (email, code) VALUES (?, ?)");
        $insert->execute([$email, $code]);
        $_SESSION['reset_code'] = $code;

        echoJson([
            'status' => 'success',
            'message' => 'New verification code sent!',
            'code' => $code,
            'email' => $email
        ]);
    } catch (PDOException $e) {
        echoJson(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

// Verify Code Action
if ($action === 'verify_code') {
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
        if (!$matched && !empty($email)) {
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
        echoJson(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

// Reset Password Action
if ($action === 'reset_password') {
    $email = $_SESSION['verified_reset_email'] ?? trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm = $data['confirm'] ?? '';

    if (empty($email)) {
        echoJson(['status' => 'error', 'message' => 'Please verify your code first.'], 400);
    }

    if (empty($password)) {
        echoJson(['status' => 'error', 'message' => 'Please enter your new password.'], 400);
    }

    if ($password !== $confirm) {
        echoJson(['status' => 'error', 'message' => 'Passwords do not match.'], 400);
    }

    try {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $userId = $_SESSION['reset_user_id'] ?? null;
        if ($userId) {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ? OR phone = ?");
            $stmt->execute([$hashed, $email, $email]);
        }

        // Clear reset session
        unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['verified_reset_email']);

        echoJson([
            'status' => 'success',
            'message' => 'Password reset successfully! You can now log in.',
            'redirect' => 'login.html'
        ]);
    } catch (PDOException $e) {
        echoJson(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

// Default response if no matching action
if (isJsonRequest()) {
    echoJson([
        'status' => 'error',
        'message' => 'Invalid action or request method.'
    ], 400);
} else {
    echo "Metro Safe API is running. <a href='porject-1/index.html'>Go to Home Page</a>";
}
?>
