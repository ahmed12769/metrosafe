<?php
// view-reports.php - Visual Dashboard to View All Submitted Reports
require_once __DIR__ . '/db.php';

try {
    if ($pdo) {
        $stmt = $pdo->query("SELECT * FROM reports ORDER BY id DESC");
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $reports = [];
    }
} catch (Exception $e) {
    $reports = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Control Room - Reports Dashboard | Metro Safe</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', sans-serif;
      background: #03163d;
      color: #fff;
      padding: 30px 20px;
      min-height: 100vh;
    }
    .container {
      max-width: 1200px;
      margin: 0 auto;
    }
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
      padding-bottom: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    h1 {
      font-size: 26px;
      color: #8fe0ff;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .stats {
      display: flex;
      gap: 15px;
      margin-bottom: 25px;
    }
    .stat-card {
      flex: 1;
      background: rgba(10, 45, 120, 0.5);
      border: 1px solid #1c6fd8;
      border-radius: 16px;
      padding: 18px 24px;
    }
    .stat-card span {
      font-size: 13px;
      color: #1aa3f7;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .stat-card h2 {
      font-size: 30px;
      margin-top: 6px;
      color: #fff;
    }
    .table-container {
      background: rgba(10, 45, 120, 0.35);
      border: 1px solid #1c6fd8;
      border-radius: 20px;
      overflow-x: auto;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
    }
    th, td {
      padding: 16px 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 14px;
    }
    th {
      background: rgba(8, 30, 90, 0.8);
      color: #8fe0ff;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 12px;
      letter-spacing: 0.5px;
    }
    tr:hover td {
      background: rgba(255, 255, 255, 0.03);
    }
    .badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }
    .badge-incident {
      background: rgba(255, 75, 75, 0.2);
      color: #ff6b6b;
      border: 1px solid #ff4b4b;
    }
    .badge-regular {
      background: rgba(26, 163, 247, 0.2);
      color: #1aa3f7;
      border: 1px solid #1aa3f7;
    }
    .badge-status {
      background: rgba(0, 245, 46, 0.15);
      color: #00f52e;
      border: 1px solid #00f52e;
    }
    .nav-links a {
      color: #1aa3f7;
      text-decoration: none;
      font-size: 14px;
      padding: 8px 16px;
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: background 0.2s;
    }
    .nav-links a:hover {
      background: rgba(26, 163, 247, 0.2);
    }
  </style>
</head>
<body>

  <div class="container">
    <header>
      <h1><i class="bi bi-shield-check"></i> Metro Safe - Control Room Reports</h1>
      <div class="nav-links">
        <a href="porject-2/index.html"><i class="bi bi-plus-circle"></i> Submit Report</a>
        <a href="track-people/index.php"><i class="bi bi-geo-alt"></i> Live Tracking</a>
        <a href="metro-track/index.html"><i class="bi bi-clock-history"></i> Track Report</a>
        <a href="index.html"><i class="bi bi-house"></i> Home</a>
      </div>
    </header>

    <div class="stats">
      <div class="stat-card">
        <span>Total Reports</span>
        <h2><?= count($reports) ?></h2>
      </div>
      <div class="stat-card">
        <span>Incident Reports</span>
        <h2><?= count(array_filter($reports, fn($r) => $r['report_type'] === 'incident')) ?></h2>
      </div>
      <div class="stat-card">
        <span>Regular Issues</span>
        <h2><?= count(array_filter($reports, fn($r) => $r['report_type'] === 'regular')) ?></h2>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Report Number</th>
            <th>Type</th>
            <th>Category</th>
            <th>Reporter Email</th>
            <th>Status</th>
            <th>Date &amp; Time</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reports)): ?>
            <tr>
              <td colspan="8" style="text-align: center; padding: 40px; color: #8fe0ff;">No reports submitted yet.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($reports as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r['id']) ?></td>
                <td style="font-weight: 600; color: #8fe0ff;"><?= htmlspecialchars($r['report_number']) ?></td>
                <td>
                  <span class="badge <?= $r['report_type'] === 'incident' ? 'badge-incident' : 'badge-regular' ?>">
                    <?= htmlspecialchars(strtoupper($r['report_type'])) ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($r['incident_category'] ?: 'General') ?></td>
                <td><?= htmlspecialchars($r['user_email'] ?: 'Anonymous Passenger') ?></td>
                <td>
                  <span class="badge badge-status"><?= htmlspecialchars($r['status']) ?></span>
                </td>
                <td style="color: #ccc;"><?= htmlspecialchars($r['created_at']) ?></td>
                <td>
                  <a href="metrosafe-report/index.php?id=<?= $r['id'] ?>" target="_blank" style="color: #1aa3f7; text-decoration: none; font-weight: 500;">
                    <i class="bi bi-box-arrow-up-right"></i> View
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</body>
</html>

