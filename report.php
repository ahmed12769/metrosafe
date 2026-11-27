<?php
// report.php - Handles Incident & Issue Reports API
require_once __DIR__ . '/db.php';

$data = getRequestData();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $report_type = trim($data['report_type'] ?? 'incident');
    $incident_category = trim($data['incident_category'] ?? $data['category'] ?? '');
    $description = !empty($data['description']) ? trim($data['description']) : '';
    $metro_line = trim($data['metro_line'] ?? $data['line'] ?? '');
    $location_details = trim($data['location_details'] ?? $data['location'] ?? '');
    $attachment_path = '';

    // Handle uploaded file if present
    if (!empty($_FILES['file']['name'])) {
        $uploadDir = __DIR__ . '/images/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '', $_FILES['file']['name']);
        if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $filename)) {
            $attachment_path = 'images/uploads/' . $filename;
        }
    }

    $user_id = $_SESSION['user_id'] ?? null;
    $user_email = $_SESSION['user_email'] ?? (!empty($data['email']) ? trim($data['email']) : null);

    if (empty($report_type)) {
        echoJson(['status' => 'error', 'message' => 'Report type is required.'], 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO reports (user_id, user_email, report_type, incident_category, description, metro_line, location_details, attachment_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'submitted')");
        $stmt->execute([$user_id, $user_email, $report_type, $incident_category, $description, $metro_line, $location_details, $attachment_path]);

        $reportId = $pdo->lastInsertId();
        $repNum = '#MS-' . date('Ymd') . '-' . str_pad($reportId, 3, '0', STR_PAD_LEFT);

        $updateStmt = $pdo->prepare("UPDATE reports SET report_number = ? WHERE id = ?");
        $updateStmt->execute([$repNum, $reportId]);

        $now = date('Y-m-d H:i:s');
        $formattedDate = strtoupper(date('M d , Y . h:iA', strtotime($now)));

        echoJson([
            'status' => 'success',
            'message' => 'Your report has been submitted successfully!',
            'report_id' => $reportId,
            'report_number' => $repNum,
            'report_type' => $report_type,
            'incident_category' => $incident_category,
            'created_at' => $now,
            'formatted_date' => $formattedDate
        ]);
    } catch(PDOException $e) {
        echoJson(['status' => 'error', 'message' => 'Failed to save report: ' . $e->getMessage()], 500);
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try {
        $idParam = $_GET['id'] ?? null;
        $numParam = $_GET['number'] ?? null;

        if ($idParam || $numParam) {
            if ($idParam === 'latest') {
                $stmt = $pdo->query("SELECT * FROM reports ORDER BY id DESC LIMIT 1");
            } elseif ($numParam) {
                $stmt = $pdo->prepare("SELECT * FROM reports WHERE report_number = ? LIMIT 1");
                $stmt->execute([$numParam]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ? OR report_number = ? LIMIT 1");
                $stmt->execute([$idParam, $idParam]);
            }

            $report = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($report) {
                $report['formatted_date'] = strtoupper(date('M d , Y . h:iA', strtotime($report['created_at'])));
                echoJson([
                    'status' => 'success',
                    'report' => $report
                ]);
            } else {
                echoJson(['status' => 'error', 'message' => 'Report not found.'], 404);
            }
        }

        $user_id = $_SESSION['user_id'] ?? null;
        if ($user_id) {
            $stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY id DESC LIMIT 20");
            $stmt->execute([$user_id]);
        } else {
            $stmt = $pdo->query("SELECT * FROM reports ORDER BY id DESC LIMIT 10");
        }
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($reports as &$rep) {
            $rep['formatted_date'] = strtoupper(date('M d , Y . h:iA', strtotime($rep['created_at'])));
        }
        echoJson([
            'status' => 'success',
            'reports' => $reports
        ]);
    } catch(PDOException $e) {
        echoJson(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
} else {
    echoJson(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}
?>
