<?php
session_start();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'RANGER') {
    header('Location: login.html?error=invalid');
    exit;
}

require_once __DIR__ . '/backend/dbconfiguration.php';
$pdo = getPDO();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function severityClass(string $severity): string
{
    $severity = strtoupper($severity);
    if ($severity === 'CRITICAL') return 'badge-critical';
    if ($severity === 'HIGH') return 'badge-high';
    if ($severity === 'MEDIUM') return 'badge-medium';
    return 'badge-success';
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$userStmt = $pdo->prepare("SELECT u.full_name, u.zone_id, z.zone_name FROM users u LEFT JOIN zones z ON z.zone_id = u.zone_id WHERE u.user_id = :user_id LIMIT 1");
$userStmt->execute(['user_id' => $userId]);
$user = $userStmt->fetch() ?: ['full_name' => 'Ranger', 'zone_id' => null, 'zone_name' => 'Unassigned'];
$zoneId = $user['zone_id'] !== null ? (int)$user['zone_id'] : null;

$incidents = [];
if ($zoneId !== null) {
    $stmt = $pdo->prepare("\n        SELECT incident_id, category, severity, description, latitude, longitude, source, status, created_at\n        FROM incidents\n        WHERE zone_id = :zone_id\n        ORDER BY created_at DESC\n    ");
    $stmt->execute(['zone_id' => $zoneId]);
    $incidents = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incidents | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar"><div class="navbar-inner"><a href="rangerdashboard.html" class="brand"><span class="brand-icon">🛡️</span><span>Wildlife Sentinel</span></a><div class="nav-links"><a href="rangerdashboard.html" class="nav-link">Dashboard</a><a href="alerts.php" class="nav-link">Alerts</a><a href="incidents.php" class="nav-link active">Incidents</a><a href="patrols.php" class="nav-link">Patrols</a></div></div></nav>
    <main class="page"><div class="container"><header class="dashboard-header"><div><span class="badge badge-info">INCIDENTS</span><h1>Incident Log</h1><p class="text-muted">Recent incidents for your assigned zone come directly from the database.</p></div></header><section class="card"><div class="card-body"><?php if (empty($incidents)): ?><div class="text-small text-muted">No incidents found for your assigned zone.</div><?php else: ?><div class="timeline"><?php foreach ($incidents as $incident): ?><div class="timeline-item"><div class="timeline-dot"></div><div><div class="badge <?php echo severityClass((string)$incident['severity']); ?>"><?php echo h((string)$incident['severity']); ?></div><h3 class="timeline-title"><?php echo h((string)$incident['category']); ?></h3><p class="text-small text-muted"><?php echo h((string)($incident['description'] ?: 'No description available.')); ?></p><span class="timeline-time"><?php echo h((string)$incident['created_at']); ?></span></div></div><?php endforeach; ?></div><?php endif; ?></div></section></div></main>
</body>
</html>
