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

$userId = (int)($_SESSION['user_id'] ?? 0);
$userStmt = $pdo->prepare("SELECT u.full_name, u.zone_id, z.zone_name, z.description, z.risk_level FROM users u LEFT JOIN zones z ON z.zone_id = u.zone_id WHERE u.user_id = :user_id LIMIT 1");
$userStmt->execute(['user_id' => $userId]);
$user = $userStmt->fetch() ?: ['full_name' => 'Ranger', 'zone_id' => null, 'zone_name' => 'Unassigned', 'description' => '', 'risk_level' => 'LOW'];
$zoneId = $user['zone_id'] !== null ? (int)$user['zone_id'] : null;

$recentIncidents = [];
$recentResponses = [];
if ($zoneId !== null) {
    $incidentStmt = $pdo->prepare("\n        SELECT incident_id, category, severity, description, status, created_at\n        FROM incidents\n        WHERE zone_id = :zone_id\n        ORDER BY created_at DESC\n        LIMIT 6\n    ");
    $incidentStmt->execute(['zone_id' => $zoneId]);
    $recentIncidents = $incidentStmt->fetchAll();

    $responseStmt = $pdo->prepare("\n        SELECT r.action, r.notes, r.responded_at, a.alert_type, i.category\n        FROM responses r\n        INNER JOIN alerts a ON a.alert_id = r.alert_id\n        INNER JOIN incidents i ON i.incident_id = a.incident_id\n        WHERE r.ranger_id = :ranger_id\n        ORDER BY r.responded_at DESC\n        LIMIT 6\n    ");
    $responseStmt->execute(['ranger_id' => $userId]);
    $recentResponses = $responseStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patrols | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar"><div class="navbar-inner"><a href="rangerdashboard.html" class="brand"><span class="brand-icon">🛡️</span><span>Wildlife Sentinel</span></a><div class="nav-links"><a href="rangerdashboard.html" class="nav-link">Dashboard</a><a href="alerts.php" class="nav-link">Alerts</a><a href="incidents.php" class="nav-link">Incidents</a><a href="patrols.php" class="nav-link active">Patrols</a></div></div></nav>
    <main class="page"><div class="container"><header class="dashboard-header"><div><span class="badge badge-info">PATROLS</span><h1>Patrol Overview</h1><p class="text-muted">Patrol planning is based on your assigned zone and the latest database activity.</p></div></header><section class="stats-grid admin-stat-grid"><div class="stat-card"><div class="stat-icon">🗺️</div><div class="stat-value"><?php echo $user['zone_name'] ? 1 : 0; ?></div><div class="stat-label">Assigned Zone</div></div><div class="stat-card"><div class="stat-icon">🚨</div><div class="stat-value"><?php echo count($recentIncidents); ?></div><div class="stat-label">Recent Incidents</div></div><div class="stat-card"><div class="stat-icon">🛡️</div><div class="stat-value"><?php echo count($recentResponses); ?></div><div class="stat-label">Recent Responses</div></div><div class="stat-card"><div class="stat-icon">⚠️</div><div class="stat-value"><?php echo h((string)$user['risk_level']); ?></div><div class="stat-label">Zone Risk</div></div></section><section class="card"><div class="card-header"><div><h2 class="card-title">Assigned Zone</h2><p class="card-subtitle"><?php echo h((string)($user['description'] ?: 'No zone description available.')); ?></p></div></div><div class="card-body"><strong><?php echo h((string)$user['zone_name']); ?></strong></div></section><section class="card"><div class="card-header"><div><h2 class="card-title">Recommended Patrol Focus</h2><p class="card-subtitle">Recent incidents suggest where patrol effort should go next.</p></div></div><div class="timeline"><?php if (empty($recentIncidents)): ?><div class="text-small text-muted">No incidents available for patrol planning.</div><?php else: ?><?php foreach ($recentIncidents as $incident): ?><div class="timeline-item"><div class="timeline-dot"></div><div><h3 class="timeline-title"><?php echo h((string)$incident['category']); ?></h3><p class="text-small text-muted"><?php echo h((string)($incident['description'] ?: 'No description available.')); ?></p><span class="timeline-time"><?php echo h((string)$incident['created_at']); ?></span></div></div><?php endforeach; ?><?php endif; ?></div></section><section class="card"><div class="card-header"><div><h2 class="card-title">Recent Patrol Responses</h2><p class="card-subtitle">Logged actions tied to your ranger account.</p></div></div><div class="timeline"><?php if (empty($recentResponses)): ?><div class="text-small text-muted">No responses logged yet.</div><?php else: ?><?php foreach ($recentResponses as $response): ?><div class="timeline-item"><div class="timeline-dot"></div><div><h3 class="timeline-title"><?php echo h((string)$response['action']); ?></h3><p class="text-small text-muted"><?php echo h((string)($response['notes'] ?: $response['alert_type'])); ?></p><span class="timeline-time"><?php echo h((string)$response['responded_at']); ?></span></div></div><?php endforeach; ?><?php endif; ?></div></section></div></main>
</body>
</html>
