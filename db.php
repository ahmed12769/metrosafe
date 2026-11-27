<?php
// db.php - Central Database Connection and Helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-Requested-With");

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'metrosafe';

try {
    $schemaLock = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'metrosafe_schema_v1.lock';
    if (file_exists($schemaLock)) {
        $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } else {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
    $pdo->exec("USE `$db_name`");

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Ensure phone column exists
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL");
    } catch(Exception $ex) {}

    // Create password_resets table
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        code VARCHAR(10) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create reports table
    $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_number VARCHAR(50) DEFAULT NULL,
        user_id INT NULL,
        user_email VARCHAR(255) NULL,
        report_type VARCHAR(50) NOT NULL,
        incident_category VARCHAR(100) NULL,
        description TEXT NULL,
        status VARCHAR(50) DEFAULT 'submitted',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Ensure report_number column exists
    try {
        $pdo->exec("ALTER TABLE reports ADD COLUMN report_number VARCHAR(50) DEFAULT NULL");
        $pdo->exec("ALTER TABLE reports ADD COLUMN metro_line VARCHAR(50) DEFAULT NULL");
        $pdo->exec("ALTER TABLE reports ADD COLUMN location_details VARCHAR(255) DEFAULT NULL");
        $pdo->exec("ALTER TABLE reports ADD COLUMN attachment_path VARCHAR(255) DEFAULT NULL");
    } catch(Exception $ex) {}

    // Backfill any empty report numbers
    try {
        $rows = $pdo->query("SELECT id, created_at FROM reports WHERE report_number IS NULL OR report_number = ''")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $repNum = '#MS-' . date('Ymd', strtotime($r['created_at'])) . '-' . str_pad($r['id'], 3, '0', STR_PAD_LEFT);
            $uStmt = $pdo->prepare("UPDATE reports SET report_number = ? WHERE id = ?");
            $uStmt->execute([$repNum, $r['id']]);
        }
    } catch(Exception $ex) {}

    // Create tracking_requests table
    $pdo->exec("CREATE TABLE IF NOT EXISTS tracking_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_code VARCHAR(50) NOT NULL UNIQUE,
        tracking_type VARCHAR(50) NOT NULL,
        target_value VARCHAR(100) NOT NULL,
        person_name VARCHAR(100) DEFAULT 'Ahmed Mohamed',
        phone_number VARCHAR(50) DEFAULT '010 12345678',
        current_station VARCHAR(100) DEFAULT 'Attaba Station',
        platform VARCHAR(50) DEFAULT 'Platform 1',
        train_car VARCHAR(50) DEFAULT 'Car 2',
        direction VARCHAR(100) DEFAULT 'To Sadat',
        estimated_arrival VARCHAR(50) DEFAULT '12:58 PM (in 6 min)',
        status VARCHAR(50) DEFAULT 'In Progress',
        confidence VARCHAR(20) DEFAULT '94%',
        photo_url VARCHAR(255) DEFAULT NULL,
        last_seen_time VARCHAR(50) DEFAULT '12:45 PM',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Ensure columns exist on tracking_requests
    try {
        $pdo->exec("ALTER TABLE tracking_requests ADD COLUMN platform VARCHAR(50) DEFAULT 'Platform 1'");
        $pdo->exec("ALTER TABLE tracking_requests ADD COLUMN confidence VARCHAR(20) DEFAULT '94%'");
        $pdo->exec("ALTER TABLE tracking_requests ADD COLUMN photo_url VARCHAR(255) DEFAULT NULL");
        $pdo->exec("ALTER TABLE tracking_requests ADD COLUMN last_seen_time VARCHAR(50) DEFAULT '12:45 PM'");
    } catch (Exception $ex) {}

    // Create camera_alerts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS camera_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_code VARCHAR(50) DEFAULT 'TRK-1261155423',
        station_name VARCHAR(100) DEFAULT 'Sadat Station',
        platform VARCHAR(50) DEFAULT 'Platform 2',
        direction VARCHAR(100) DEFAULT 'Direction Helwan',
        confidence VARCHAR(20) DEFAULT '94%',
        snapshot_url VARCHAR(255) DEFAULT '150e0afe-3ea7-49b2-bf52-a4c6a2e35484.jpg',
        status VARCHAR(50) DEFAULT 'Reviewing',
        alert_time VARCHAR(50) DEFAULT '12:45:10 PM',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed camera_alerts if empty
    try {
        $chkAlert = $pdo->query("SELECT id FROM camera_alerts LIMIT 1")->fetch();
        if (!$chkAlert) {
            $pdo->exec("INSERT INTO camera_alerts 
                (tracking_code, station_name, platform, direction, confidence, snapshot_url, status, alert_time) 
                VALUES 
                ('TRK-1261155423', 'Sadat Station', 'Platform 2', 'Direction Helwan', '94%', '150e0afe-3ea7-49b2-bf52-a4c6a2e35484.jpg', 'Security Team Alerted', '12:45:10 PM')");
        }
    } catch (Exception $ex) {}

    // Seed recent tracked people into tracking_requests
    try {
        $seedPeople = [
            [
                'code' => 'TRK-1261155423',
                'name' => 'Ahmed Mohamed',
                'phone' => '01012345678',
                'station' => 'Attaba Station',
                'platform' => 'Platform 1',
                'direction' => 'To Sadat',
                'status' => 'In Progress',
                'time' => '12:45 PM',
                'photo' => 'cfba43dd-bc94-4fdf-abe6-48d0e54977be.jpg'
            ],
            [
                'code' => 'TRK-1261155401',
                'name' => 'Najra Taha Hamed',
                'phone' => '01098765432',
                'station' => 'Sadat Station',
                'platform' => 'Platform 2',
                'direction' => 'To Helwan',
                'status' => 'Under Review',
                'time' => '11:32 AM',
                'photo' => 'cc161902-f26b-482b-8280-9044804e2fde.jpg'
            ],
            [
                'code' => 'TRK-1261155387',
                'name' => 'Mostafa Hassan',
                'phone' => '01155443322',
                'station' => 'El Marg Station',
                'platform' => 'Platform 1',
                'direction' => 'To Helwan',
                'status' => 'In Progress',
                'time' => '10:18 AM',
                'photo' => 'fe6928a5-b42d-4797-886a-eea296ff30a3.jpg'
            ],
            [
                'code' => 'TRK-1261155424',
                'name' => 'Yasmin El Sayed',
                'phone' => '01233445566',
                'station' => 'Nasser Station',
                'platform' => 'Platform 3',
                'direction' => 'To Shubra',
                'status' => 'Resolved',
                'time' => '09:04 AM',
                'photo' => 'a2b9c1d3-6c08-466a-b7d4-8ea9afd33a2a.jpg'
            ]
        ];

        foreach ($seedPeople as $p) {
            $chk = $pdo->prepare("SELECT id FROM tracking_requests WHERE tracking_code = ?");
            $chk->execute([$p['code']]);
            if (!$chk->fetch()) {
                $ins = $pdo->prepare("INSERT INTO tracking_requests 
                    (tracking_code, tracking_type, target_value, person_name, phone_number, current_station, platform, direction, status, last_seen_time, photo_url) 
                    VALUES (?, 'id', ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    $p['code'], $p['code'], $p['name'], $p['phone'], $p['station'], $p['platform'], $p['direction'], $p['status'], $p['time'], $p['photo']
                ]);
            }
        }
    } catch (Exception $ex) {}
    @file_put_contents($schemaLock, '1');
    }

} catch(PDOException $e) {
    // Graceful fallback if MySQL is offline or socket restricted
    $pdo = null;
    $dbError = $e->getMessage();
}

// Helpers
function isJsonRequest() {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['HTTP_CONTENT_TYPE'] ?? $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return (strpos($accept, 'application/json') !== false) ||
           (strpos($contentType, 'application/json') !== false) ||
           (strtolower($requestedWith) === 'xmlhttprequest');
}

function echoJson($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getRequestData() {
    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput, true);
    return is_array($jsonInput) ? array_merge($_POST, $jsonInput) : $_POST;
}
?>

