<?php
/**
 * admindashboarddata.php
 * Returns database-driven dashboard data for the system admin view.
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'unauthorized',
    ]);
    exit;
}

function fetchValue(PDO $pdo, string $sql, array $params = []): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function fetchAllRows(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function tableExists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = :table_name"
    );
    $stmt->execute(['table_name' => $tableName]);

    return (int)$stmt->fetchColumn() > 0;
}

function initialsFromName(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= substr($part, 0, 1);
        }

        if (strlen($letters) >= 2) {
            break;
        }
    }

    return strtoupper($letters ?: 'A');
}

$totalUsers = fetchValue($pdo, 'SELECT COUNT(*) FROM users');
$activeUsers = fetchValue($pdo, "SELECT COUNT(*) FROM users WHERE status = 'ACTIVE'");
$totalZones = fetchValue($pdo, 'SELECT COUNT(*) FROM zones');
$activeZones = fetchValue($pdo, "SELECT COUNT(*) FROM zones WHERE is_active = 1");
$criticalZones = fetchValue($pdo, "SELECT COUNT(*) FROM zones WHERE UPPER(risk_level) = 'CRITICAL'");
$systemSettingsTableExists = tableExists($pdo, 'system_settings');

$alertRulesTableExists = tableExists($pdo, 'alert_rules');
$dataSourcesTableExists = tableExists($pdo, 'data_sources');
$activityTableExists = tableExists($pdo, 'admin_activity_logs');

$totalAlertRules = $alertRulesTableExists ? fetchValue($pdo, 'SELECT COUNT(*) FROM alert_rules') : 0;
$activeAlertRules = $alertRulesTableExists ? fetchValue($pdo, "SELECT COUNT(*) FROM alert_rules WHERE is_active = 1") : 0;
$totalDataSources = $dataSourcesTableExists ? fetchValue($pdo, 'SELECT COUNT(*) FROM data_sources') : 0;
$activeDataSources = $dataSourcesTableExists ? fetchValue($pdo, "SELECT COUNT(*) FROM data_sources WHERE status = 'ACTIVE'") : 0;
$warningDataSources = $dataSourcesTableExists ? fetchValue($pdo, "SELECT COUNT(*) FROM data_sources WHERE status = 'WARNING'") : 0;
$offlineDataSources = $dataSourcesTableExists ? fetchValue($pdo, "SELECT COUNT(*) FROM data_sources WHERE status = 'OFFLINE'") : 0;

$profileName = trim((string)($_SESSION['full_name'] ?? 'System Admin'));
$profileRole = (string)($_SESSION['role'] ?? 'ADMIN');

$userRows = fetchAllRows($pdo, "
    SELECT u.user_id, u.full_name, u.email, u.role, u.status, z.zone_name
    FROM users u
    LEFT JOIN zones z ON z.zone_id = u.zone_id
    ORDER BY u.created_at DESC
    LIMIT 5
");

$zoneRows = fetchAllRows($pdo, "
    SELECT zone_id, zone_name, description, risk_level, is_active, latitude, longitude
    FROM zones
    ORDER BY created_at DESC
    LIMIT 5
");

$alertRuleRows = $alertRulesTableExists ? fetchAllRows($pdo, "
    SELECT rule_id, rule_name, description, severity, threshold_value, is_active, updated_at
    FROM alert_rules
    ORDER BY updated_at DESC, rule_id DESC
    LIMIT 5
") : [];

$configRows = $systemSettingsTableExists ? fetchAllRows($pdo, "
    SELECT setting_name, setting_value, description, updated_at
    FROM system_settings
    ORDER BY updated_at DESC, setting_id DESC
    LIMIT 6
") : [];

$dataSourceRows = $dataSourcesTableExists ? fetchAllRows($pdo, "
    SELECT source_id, source_name, source_type, status, last_sync_at, details
    FROM data_sources
    ORDER BY updated_at DESC, source_id DESC
    LIMIT 5
") : [];

$activityRows = $activityTableExists ? fetchAllRows($pdo, "
    SELECT a.activity_id, a.action_type, a.entity_type, a.entity_name, a.description, a.created_at, u.full_name AS actor_name
    FROM admin_activity_logs a
    LEFT JOIN users u ON u.user_id = a.actor_user_id
    ORDER BY a.created_at DESC, a.activity_id DESC
    LIMIT 8
") : [];

$configItems = [];
foreach ($configRows as $row) {
    $configItems[] = [
        'name' => $row['setting_name'],
        'value' => $row['setting_value'],
        'description' => $row['description'] ?? '',
        'updated_at' => $row['updated_at'],
    ];
}

try {
    $response = [
        'success' => true,
        'profile' => [
            'full_name' => $profileName,
            'role' => $profileRole,
            'role_label' => 'Administrator',
            'initials' => initialsFromName($profileName),
        ],
        'stats' => [
            'users' => $totalUsers,
            'active_users' => $activeUsers,
            'zones' => $activeZones,
            'critical_zones' => $criticalZones,
            'alert_rules' => $activeAlertRules,
            'data_sources' => $activeDataSources,
            'warning_data_sources' => $warningDataSources,
            'offline_data_sources' => $offlineDataSources,
        ],
        'user_admin' => array_map(static function (array $row): array {
            return [
                'user_id' => (int)$row['user_id'],
                'full_name' => $row['full_name'],
                'email' => $row['email'],
                'role' => $row['role'],
                'status' => $row['status'],
                'zone_name' => $row['zone_name'] ?? 'Unassigned',
            ];
        }, $userRows),
        'zones' => array_map(static function (array $row): array {
            return [
                'zone_id' => (int)$row['zone_id'],
                'zone_name' => $row['zone_name'],
                'description' => $row['description'] ?? '',
                'risk_level' => $row['risk_level'],
                'is_active' => (bool)$row['is_active'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
            ];
        }, $zoneRows),
        'alert_rules' => array_map(static function (array $row): array {
            return [
                'rule_id' => (int)$row['rule_id'],
                'rule_name' => $row['rule_name'],
                'description' => $row['description'],
                'severity' => $row['severity'],
                'threshold_value' => $row['threshold_value'],
                'is_active' => (bool)$row['is_active'],
                'updated_at' => $row['updated_at'],
            ];
        }, $alertRuleRows),
        'config' => $configItems,
        'data_sources' => array_map(static function (array $row): array {
            return [
                'source_id' => (int)$row['source_id'],
                'source_name' => $row['source_name'],
                'source_type' => $row['source_type'],
                'status' => $row['status'],
                'last_sync_at' => $row['last_sync_at'],
                'details' => $row['details'],
            ];
        }, $dataSourceRows),
        'activity' => array_map(static function (array $row): array {
            return [
                'activity_id' => (int)$row['activity_id'],
                'actor_name' => $row['actor_name'] ?? 'System',
                'action_type' => $row['action_type'],
                'entity_type' => $row['entity_type'],
                'entity_name' => $row['entity_name'],
                'description' => $row['description'],
                'created_at' => $row['created_at'],
            ];
        }, $activityRows),
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $throwable) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'dashboard_unavailable',
        'message' => 'Unable to load live data from the database.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    error_log('Admin dashboard data error: ' . $throwable->getMessage());
}
