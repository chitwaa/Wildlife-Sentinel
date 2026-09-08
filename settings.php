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

function tableExists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare("\n        SELECT COUNT(*)\n        FROM information_schema.tables\n        WHERE table_schema = DATABASE()\n          AND table_name = :table_name\n    ");
    $stmt->execute(['table_name' => $tableName]);
    return (int)$stmt->fetchColumn() > 0;
}

function fetchAllSafe(PDO $pdo, string $tableName, string $sql): array
{
    if (!tableExists($pdo, $tableName)) {
        return [];
    }

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

$systemSettings = fetchAllSafe($pdo, 'system_settings', "\n    SELECT setting_name, setting_value, description, updated_at\n    FROM system_settings\n    ORDER BY updated_at DESC, setting_id DESC\n");
$alertRules = fetchAllSafe($pdo, 'alert_rules', "\n    SELECT rule_name, description, severity, threshold_value, is_active, updated_at\n    FROM alert_rules\n    ORDER BY updated_at DESC, rule_id DESC\n");
$dataSources = fetchAllSafe($pdo, 'data_sources', "\n    SELECT source_name, source_type, status, last_sync_at, details\n    FROM data_sources\n    ORDER BY updated_at DESC, source_id DESC\n");

$activeSettings = count($systemSettings);
$activeRules = 0;
$activeSources = 0;
$warningSources = 0;

foreach ($alertRules as $rule) {
    if ((int)$rule['is_active'] === 1) {
        $activeRules++;
    }
}

foreach ($dataSources as $source) {
    $status = strtoupper((string)$source['status']);
    if ($status === 'ACTIVE') {
        $activeSources++;
    }
    if ($status === 'WARNING') {
        $warningSources++;
    }
}

function statusTone(string $status): string
{
    $status = strtoupper($status);
    if ($status === 'ACTIVE') {
        return 'badge-success';
    }
    if ($status === 'WARNING') {
        return 'badge-warning';
    }
    return 'badge-danger';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Wildlife Sentinel</title>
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
                <a href="zones.php" class="nav-link">Zones</a>
                <a href="settings.php" class="nav-link active">Settings</a>
            </div>
            <div class="nav-actions">
                <a class="btn btn-primary btn-sm" href="admincreateaccount.html">Add User</a>
            </div>
        </div>
    </nav>

    <main class="page">
        <div class="container">
            <header class="dashboard-header">
                <div>
                    <span class="badge badge-info">SYSTEM SETTINGS</span>
                    <h1>Settings & Controls</h1>
                    <p class="text-muted">Manage alert rules, data sources, and system configuration entries stored in the database.</p>
                </div>
            </header>

            <section class="stats-grid admin-stat-grid">
                <div class="stat-card">
                    <div class="stat-icon">⚙️</div>
                    <div class="stat-value"><?php echo $activeSettings; ?></div>
                    <div class="stat-label">Configuration Values</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🚨</div>
                    <div class="stat-value"><?php echo $activeRules; ?></div>
                    <div class="stat-label">Active Alert Rules</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📡</div>
                    <div class="stat-value"><?php echo $activeSources; ?></div>
                    <div class="stat-label">Active Sources</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-value"><?php echo $warningSources; ?></div>
                    <div class="stat-label">Warnings</div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">System Configuration</h2>
                        <p class="card-subtitle">These rows are driven by system_settings.</p>
                    </div>
                </div>
                <div class="admin-config-grid">
                    <?php if (empty($systemSettings)): ?>
                        <div class="text-small text-muted">No system settings have been saved yet.</div>
                    <?php else: ?>
                        <?php foreach ($systemSettings as $setting): ?>
                            <div class="admin-config-box">
                                <strong><?php echo h((string)$setting['setting_value']); ?></strong>
                                <span class="text-small"><?php echo h((string)$setting['setting_name']); ?></span>
                                <span class="text-small"><?php echo h((string)($setting['description'] ?: 'No description available.')); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Alert Rules</h2>
                        <p class="card-subtitle">Thresholds and severity rules used by the alert engine.</p>
                    </div>
                </div>
                <div class="admin-activity-list">
                    <?php if (empty($alertRules)): ?>
                        <div class="text-small text-muted">No alert rules are available yet.</div>
                    <?php else: ?>
                        <?php foreach ($alertRules as $rule): ?>
                            <div class="admin-activity-row">
                                <div class="admin-activity-icon">🚨</div>
                                <div>
                                    <strong><?php echo h((string)$rule['rule_name']); ?></strong>
                                    <p class="text-small text-muted"><?php echo h((string)($rule['description'] ?: 'No description available.')); ?></p>
                                </div>
                                <span class="badge <?php echo statusTone((string)$rule['is_active'] ? 'ACTIVE' : 'INACTIVE'); ?>"><?php echo ((int)$rule['is_active'] === 1) ? 'ACTIVE' : 'INACTIVE'; ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Data Sources</h2>
                        <p class="card-subtitle">Simulated, sensor, API, and manual feeds from the data_sources table.</p>
                    </div>
                </div>
                <div class="admin-data-source-list">
                    <?php if (empty($dataSources)): ?>
                        <div class="text-small text-muted">No data sources are currently configured.</div>
                    <?php else: ?>
                        <?php foreach ($dataSources as $source): ?>
                            <div class="admin-data-source">
                                <div class="admin-data-info">
                                    <div class="admin-data-icon">📡</div>
                                    <div>
                                        <strong><?php echo h((string)$source['source_name']); ?></strong>
                                        <p class="text-small text-muted"><?php echo h((string)$source['source_type']); ?> · <?php echo h((string)($source['details'] ?: 'No details available.')); ?></p>
                                    </div>
                                </div>
                                <div class="admin-data-status <?php echo h(strtolower((string)$source['status'])); ?>"><?php echo h((string)$source['status']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
