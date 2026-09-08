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

function badgeClass(string $severity): string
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

$alerts = [];
if ($zoneId !== null) {
    $stmt = $pdo->prepare("\n        SELECT a.alert_id, a.alert_type, a.severity, a.status, a.created_at, i.category, i.description, i.source, z.zone_name\n        FROM alerts a\n        INNER JOIN incidents i ON i.incident_id = a.incident_id\n        INNER JOIN zones z ON z.zone_id = i.zone_id\n        WHERE i.zone_id = :zone_id\n        ORDER BY FIELD(a.severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW'), a.created_at DESC\n    ");
    $stmt->execute(['zone_id' => $zoneId]);
    $alerts = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerts | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar"><div class="navbar-inner"><a href="rangerdashboard.html" class="brand"><span class="brand-icon">🛡️</span><span>Wildlife Sentinel</span></a><div class="nav-links"><a href="rangerdashboard.html" class="nav-link">Dashboard</a><a href="alerts.php" class="nav-link active">Alerts</a><a href="incidents.php" class="nav-link">Incidents</a><a href="patrols.php" class="nav-link">Patrols</a></div></div></nav>
    <main class="page"><div class="container"><header class="dashboard-header"><div><span class="badge badge-info">ALERTS</span><h1>Active Alerts</h1><p class="text-muted">All alerts in your assigned zone are pulled from the database.</p></div></header><section class="card"><div class="card-body"><div class="alert-list"><?php if (empty($alerts)): ?><div class="text-small text-muted">No alerts found for your assigned zone.</div><?php else: foreach ($alerts as $alert): ?><article class="alert-card <?php echo strtolower((string)$alert['severity']); ?>"><div class="alert-top"><div><span class="badge <?php echo badgeClass((string)$alert['severity']); ?>"><?php echo h((string)$alert['severity']); ?></span><h3 class="alert-title"><?php echo h((string)$alert['alert_type']); ?></h3></div><span class="text-small text-muted"><?php echo h((string)$alert['created_at']); ?></span></div><p class="alert-description"><?php echo h((string)($alert['description'] ?: 'No incident description available.')); ?></p><div class="alert-meta"><span>📍 <?php echo h((string)$alert['zone_name']); ?></span><span>📡 <?php echo h((string)$alert['source']); ?></span></div></article><?php endforeach; endif; ?></div></div></section></div></main>
</body>
</html>
