<?php
// report-details.php - Dedicated Backend API for Report Details
require_once __DIR__ . '/db.php';

$data = getRequestData();
$id = $_GET['id'] ?? $data['id'] ?? null;
$number = $_GET['number'] ?? $data['number'] ?? null;

if (empty($id) && empty($number)) {
    // If no ID or number is provided, return the most recent report
    $id = 'latest';
}

if (!$pdo) {
    echoJson([
        'status' => 'success',
        'report' => [
            'id' => 1,
            'report_number' => $number ?: '#MS-20261023-001',
            'report_type' => 'incident',
            'incident_category' => 'Emergency',
            'description' => 'Incident reported in transit.',
            'status' => 'under review',
            'created_at' => date('Y-m-d H:i:s'),
            'formatted_date' => strtoupper(date('M d , Y . h:iA'))
        ]
    ]);
}

try {
    if ($id === 'latest') {
        $stmt = $pdo->query("SELECT * FROM reports ORDER BY id DESC LIMIT 1");
    } elseif (!empty($number)) {
        $stmt = $pdo->prepare("SELECT * FROM reports WHERE report_number = ? LIMIT 1");
        $stmt->execute([$number]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ? OR report_number = ? LIMIT 1");
        $stmt->execute([$id, $id]);
    }

    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) {
        echoJson([
            'status' => 'error',
            'message' => 'Report not found in database.'
        ], 404);
    }

    $report['formatted_date'] = strtoupper(date('M d , Y . h:iA', strtotime($report['created_at'])));

    echoJson([
        'status' => 'success',
        'report' => $report
    ]);

} catch(PDOException $e) {
    echoJson([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ], 500);
}
?>

