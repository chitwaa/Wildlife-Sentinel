<?php
/**
 * rangerdashboarddata.php
 * Returns dashboard data for the authenticated ranger.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'RANGER') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'unauthorized',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fetchOne(PDO $pdo, string $sql, array $params = [], $default = null)
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : $value;
}

function fetchAll(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function initials(string $name): string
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

    return strtoupper($letters ?: 'R');
}

function tableExists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name");
    $stmt->execute(['table_name' => $tableName]);
    return (int)$stmt->fetchColumn() > 0;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$fullName = trim((string)($_SESSION['full_name'] ?? 'Ranger'));

$userRow = fetchAll($pdo, "
    SELECT u.user_id, u.full_name, u.role, u.zone_id, z.zone_name, z.description, z.risk_level, z.is_active, z.latitude, z.longitude
    FROM users u
    LEFT JOIN zones z ON z.zone_id = u.zone_id
    WHERE u.user_id = :user_id
    LIMIT 1
", ['user_id' => $userId]);

if (empty($userRow)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'user_not_found',
        'message' => 'Assigned ranger account could not be loaded.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$userRow = $userRow[0];
$zoneId = $userRow['zone_id'] !== null ? (int)$userRow['zone_id'] : null;

$hasNotifications = tableExists($pdo, 'notifications');
$hasResponses = tableExists($pdo, 'responses');

$activeAlertCount = $zoneId !== null ? (int)fetchOne(
    $pdo,
    "SELECT COUNT(*)
     FROM alerts a
     INNER JOIN incidents i ON i.incident_id = a.incident_id
     WHERE i.zone_id = :zone_id
       AND a.status IN ('NEW', 'ACKNOWLEDGED', 'RESPONDED')",
    ['zone_id' => $zoneId],
    0
) : 0;

$highPriorityCount = $zoneId !== null ? (int)fetchOne(
    $pdo,
    "SELECT COUNT(*)
     FROM incidents
     WHERE zone_id = :zone_id
       AND severity IN ('HIGH', 'CRITICAL')
       AND status IN ('OPEN', 'INVESTIGATING')",
    ['zone_id' => $zoneId],
    0
) : 0;

$todayIncidentCount = $zoneId !== null ? (int)fetchOne(
    $pdo,
    "SELECT COUNT(*)
     FROM incidents
     WHERE zone_id = :zone_id
       AND DATE(created_at) = CURDATE()",
    ['zone_id' => $zoneId],
    0
) : 0;

$responseCount = $hasResponses ? (int)fetchOne(
    $pdo,
    "SELECT COUNT(*)
     FROM responses
     WHERE ranger_id = :ranger_id",
    ['ranger_id' => $userId],
    0
) : 0;

$unreadNotificationCount = $hasNotifications ? (int)fetchOne(
    $pdo,
    "SELECT COUNT(*)
     FROM notifications
     WHERE user_id = :user_id AND is_read = 0",
    ['user_id' => $userId],
    0
) : 0;

$zoneSummary = [
    'zone_id' => $zoneId,
    'zone_name' => $userRow['zone_name'] ?? 'Unassigned',
    'description' => $userRow['description'] ?? '',
    'risk_level' => $userRow['risk_level'] ?? 'LOW',
    'is_active' => (bool)($userRow['is_active'] ?? true),
    'latitude' => $userRow['latitude'],
    'longitude' => $userRow['longitude'],
];

$alerts = $zoneId !== null ? fetchAll($pdo, "
    SELECT
        a.alert_id,
        a.alert_type,
        a.severity,
        a.status,
        a.created_at,
        i.incident_id,
        i.category,
        i.description AS incident_description,
        i.source,
        i.status AS incident_status,
        z.zone_name
    FROM alerts a
    INNER JOIN incidents i ON i.incident_id = a.incident_id
    INNER JOIN zones z ON z.zone_id = i.zone_id
    WHERE i.zone_id = :zone_id
      AND a.status IN ('NEW', 'ACKNOWLEDGED', 'RESPONDED')
    ORDER BY FIELD(a.severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW'), a.created_at DESC
    LIMIT 5
", ['zone_id' => $zoneId]) : [];

$incidents = $zoneId !== null ? fetchAll($pdo, "
    SELECT
        incident_id,
        category,
        severity,
        description,
        latitude,
        longitude,
        source,
        status,
        created_at
    FROM incidents
    WHERE zone_id = :zone_id
    ORDER BY created_at DESC
    LIMIT 6
", ['zone_id' => $zoneId]) : [];

$responses = $hasResponses ? fetchAll($pdo, "
    SELECT
        r.response_id,
        r.action,
        r.notes,
        r.responded_at,
        a.alert_type,
        a.severity,
        i.category,
        z.zone_name
    FROM responses r
    INNER JOIN alerts a ON a.alert_id = r.alert_id
    INNER JOIN incidents i ON i.incident_id = a.incident_id
    INNER JOIN zones z ON z.zone_id = i.zone_id
    WHERE r.ranger_id = :ranger_id
    ORDER BY r.responded_at DESC
    LIMIT 5
", ['ranger_id' => $userId]) : [];

$notifications = $hasNotifications ? fetchAll($pdo, "
    SELECT
        notification_id,
        message,
        channel,
        is_read,
        created_at,
        alert_id
    FROM notifications
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 5
", ['user_id' => $userId]) : [];

$response = [
    'success' => true,
    'profile' => [
        'full_name' => $fullName,
        'role_label' => 'Ranger',
        'initials' => initials($fullName),
    ],
    'zone' => $zoneSummary,
    'stats' => [
        'active_alerts' => $activeAlertCount,
        'high_priority' => $highPriorityCount,
        'todays_incidents' => $todayIncidentCount,
        'responses_logged' => $responseCount,
        'notifications' => $unreadNotificationCount,
    ],
    'alerts' => array_map(static function (array $row): array {
        return [
            'alert_id' => (int)$row['alert_id'],
            'severity' => $row['severity'],
            'status' => $row['status'],
            'title' => $row['alert_type'],
            'description' => $row['incident_description'] ?: $row['category'],
            'zone_name' => $row['zone_name'],
            'source' => $row['source'],
            'created_at' => $row['created_at'],
            'incident_id' => (int)$row['incident_id'],
        ];
    }, $alerts),
    'incidents' => array_map(static function (array $row): array {
        return [
            'incident_id' => (int)$row['incident_id'],
            'category' => $row['category'],
            'severity' => $row['severity'],
            'description' => $row['description'],
            'latitude' => $row['latitude'],
            'longitude' => $row['longitude'],
            'source' => $row['source'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
        ];
    }, $incidents),
    'responses' => array_map(static function (array $row): array {
        return [
            'response_id' => (int)$row['response_id'],
            'action' => $row['action'],
            'notes' => $row['notes'],
            'responded_at' => $row['responded_at'],
            'alert_type' => $row['alert_type'],
            'severity' => $row['severity'],
            'category' => $row['category'],
            'zone_name' => $row['zone_name'],
        ];
    }, $responses),
    'notifications' => array_map(static function (array $row): array {
        return [
            'notification_id' => (int)$row['notification_id'],
            'message' => $row['message'],
            'channel' => $row['channel'],
            'is_read' => (bool)$row['is_read'],
            'created_at' => $row['created_at'],
            'alert_id' => (int)$row['alert_id'],
        ];
    }, $notifications),
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
