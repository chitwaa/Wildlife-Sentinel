<?php
session_start();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: login.html?error=invalid');
    exit;
}

require_once __DIR__ . '/backend/dbconfiguration.php';
$pdo = getPDO();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$stmt = $pdo->query("\n    SELECT zone_id, zone_name, description, latitude, longitude, risk_level, is_active, created_at\n    FROM zones\n    ORDER BY created_at DESC, zone_id DESC\n");
$zones = $stmt->fetchAll();

$totalZones = count($zones);
$activeZones = 0;
$highRiskZones = 0;
$criticalZones = 0;

foreach ($zones as $zone) {
    if ((int)$zone['is_active'] === 1) {
        $activeZones++;
    }

    $risk = strtoupper((string)$zone['risk_level']);
    if ($risk === 'HIGH') {
        $highRiskZones++;
    }
    if ($risk === 'CRITICAL') {
        $criticalZones++;
    }
}

function riskBadge(string $risk): string
{
    $risk = strtoupper($risk);
    if ($risk === 'CRITICAL') {
        return 'badge-danger';
    }
    if ($risk === 'HIGH' || $risk === 'MEDIUM') {
        return 'badge-warning';
    }
    return 'badge-success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zones | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="systemadmindashboard.html" class="brand">
                <span class="brand-icon">🛡️</span>
                <span>Wildlife Sentinel</span>
            </a>
            <div class="nav-links">
                <a href="systemadmindashboard.html" class="nav-link">Dashboard</a>
                <a href="users.php" class="nav-link">Users</a>
                <a href="zones.php" class="nav-link active">Zones</a>
                <a href="settings.php" class="nav-link">Settings</a>
            </div>
            <div class="nav-actions">
                <a class="btn btn-primary btn-sm" href="settings.php">Zone Settings</a>
            </div>
        </div>
    </nav>

    <main class="page">
        <div class="container">
            <header class="dashboard-header">
                <div>
                    <span class="badge badge-info">ZONE MANAGEMENT</span>
                    <h1>Manage Zones</h1>
                    <p class="text-muted">Conservation areas, coordinates, risk levels, and active state come directly from the zones table.</p>
                </div>
            </header>

            <section class="stats-grid admin-stat-grid">
                <div class="stat-card">
                    <div class="stat-icon">🗺️</div>
                    <div class="stat-value"><?php echo $totalZones; ?></div>
                    <div class="stat-label">Total Zones</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-value"><?php echo $activeZones; ?></div>
                    <div class="stat-label">Active Zones</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-value"><?php echo $highRiskZones; ?></div>
                    <div class="stat-label">High Risk</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🚨</div>
                    <div class="stat-value"><?php echo $criticalZones; ?></div>
                    <div class="stat-label">Critical Risk</div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Zone Directory</h2>
                        <p class="card-subtitle">Review each zone's location, risk, and operational state.</p>
                    </div>
                    <a href="settings.php" class="btn btn-outline btn-sm">Manage Zone Rules</a>
                </div>

                <div class="admin-zone-list">
                    <?php if (empty($zones)): ?>
                        <div class="text-small text-muted">No zones are currently defined in the database.</div>
                    <?php else: ?>
                        <?php foreach ($zones as $zone): ?>
                            <div class="admin-zone-row">
                                <div>
                                    <strong><?php echo h((string)$zone['zone_name']); ?></strong>
                                    <span class="text-small text-muted"><?php echo h((string)($zone['description'] ?: 'No description available.')); ?></span>
                                    <span class="text-small text-muted">Coordinates: <?php echo h((string)$zone['latitude']); ?>, <?php echo h((string)$zone['longitude']); ?></span>
                                </div>
                                <span class="admin-active-label"><?php echo ((int)$zone['is_active'] === 1) ? 'Active' : 'Inactive'; ?></span>
                                <span class="badge <?php echo riskBadge((string)$zone['risk_level']); ?>"><?php echo h((string)$zone['risk_level']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
