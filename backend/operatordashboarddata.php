<?php
/**
 * operatordashboarddata.php
 * Returns database-driven dashboard data for the authenticated operator.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'OPERATOR') {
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

function fetchAllRows(PDO $pdo, string $sql, array $params = []): array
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

    return strtoupper($letters ?: 'O');
}

function labelize(string $value): string
{
    return ucwords(strtolower(str_replace('_', ' ', trim($value))));
}

function severityRank(string $severity): int
{
    $severity = strtoupper(trim($severity));

    return [
        'LOW' => 1,
        'MEDIUM' => 2,
        'HIGH' => 3,
        'CRITICAL' => 4,
    ][$severity] ?? 1;
}

function riskBadgeClass(string $risk): string
{
    return [
        'LOW' => 'badge-success',
        'MEDIUM' => 'badge-medium',
        'HIGH' => 'badge-warning',
        'CRITICAL' => 'badge-danger',
    ][strtoupper($risk)] ?? 'badge-info';
}

function activityIcon(string $category, string $source): string
{
    $category = strtoupper(trim($category));
    $source = strtoupper(trim($source));

    return [
        'POACHING' => '🪤',
        'ANIMAL_DISTRESS' => '🐾',
        'HUMAN_WILDLIFE_CONFLICT' => '⚠️',
        'ENVIRONMENTAL' => '🌿',
        'SUSPICIOUS_ACTIVITY' => '👣',
    ][$category] ?? ([
        'SCOUT' => '🧭',
        'RANGER' => '🛡️',
        'AI' => '🤖',
        'SENSOR' => '📡',
        'SIMULATION' => '🧪',
    ][$source] ?? '📍');
}

function safetyState(string $label, string $riskLevel, int $openIncidents, int $activeAlerts, int $recentHighSeverity): array
{
    $riskRank = severityRank($riskLevel);

    if ($label === 'Walking Routes') {
        if ($riskRank <= 1 && $activeAlerts === 0) {
            return ['badge' => 'SAFE', 'class' => 'badge-success', 'description' => 'Operating normally based on current zone conditions.'];
        }

        if ($riskRank === 2) {
            return ['badge' => 'MONITOR', 'class' => 'badge-medium', 'description' => 'Keep guests on marked paths and review route updates.'];
        }

        return ['badge' => 'CAUTION', 'class' => 'badge-warning', 'description' => 'Use only supervised routes until conditions improve.'];
    }

    if ($label === 'Safari Routes') {
        if ($riskRank <= 2 && $activeAlerts === 0 && $recentHighSeverity === 0) {
            return ['badge' => 'SAFE', 'class' => 'badge-success', 'description' => 'Vehicle routes remain suitable for normal lodge operations.'];
        }

        if ($riskRank === 3 || $activeAlerts > 0) {
            return ['badge' => 'CAUTION', 'class' => 'badge-warning', 'description' => 'Review route timing and keep guests on guided departures.'];
        }

        return ['badge' => 'REVIEW', 'class' => 'badge-medium', 'description' => 'Confirm route plans before departure.'];
    }

    if ($riskRank >= 4 || $recentHighSeverity > 0) {
        return ['badge' => 'RESTRICT', 'class' => 'badge-danger', 'description' => 'Pause outdoor activities until the area stabilizes.'];
    }

    if ($riskRank === 3 || $openIncidents > 0) {
        return ['badge' => 'CAUTION', 'class' => 'badge-warning', 'description' => 'Use supervised scheduling and monitor weather or wildlife alerts.'];
    }

    return ['badge' => 'MONITOR', 'class' => 'badge-medium', 'description' => 'Continue normal planning while checking for new activity.'];
}

try {
    $userRows = fetchAllRows($pdo, "
        SELECT
            u.user_id,
            u.full_name,
            u.role,
            u.zone_id,
            z.zone_name,
            z.description,
            z.risk_level,
            z.is_active,
            z.latitude,
            z.longitude
        FROM users u
        LEFT JOIN zones z ON z.zone_id = u.zone_id
        WHERE u.user_id = :user_id
        LIMIT 1
    ", ['user_id' => (int)($_SESSION['user_id'] ?? 0)]);

    if (empty($userRows)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'user_not_found',
            'message' => 'Assigned operator account could not be loaded.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $userRow = $userRows[0];
    $zoneId = $userRow['zone_id'] !== null ? (int)$userRow['zone_id'] : null;
    $zoneName = $userRow['zone_name'] ?? 'Unassigned';
    $zoneRisk = strtoupper((string)($userRow['risk_level'] ?? 'LOW'));

    $incidentRows = [];
    $activeAlertCount = 0;
    $openIncidentCount = 0;
    $recentActivityCount = 0;
    $recentHighSeverityCount = 0;
    $overallRisk = $zoneRisk;

    if ($zoneId !== null) {
        $activeAlertCount = (int)fetchOne(
            $pdo,
            "SELECT COUNT(*)
             FROM alerts a
             INNER JOIN incidents i ON i.incident_id = a.incident_id
             WHERE i.zone_id = :zone_id
               AND a.status IN ('NEW', 'ACKNOWLEDGED', 'RESPONDED')",
            ['zone_id' => $zoneId],
            0
        );

        $openIncidentCount = (int)fetchOne(
            $pdo,
            "SELECT COUNT(*)
             FROM incidents
             WHERE zone_id = :zone_id
               AND status IN ('OPEN', 'INVESTIGATING')",
            ['zone_id' => $zoneId],
            0
        );

        $recentActivityCount = (int)fetchOne(
            $pdo,
            "SELECT COUNT(*)
             FROM incidents
             WHERE zone_id = :zone_id
               AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
            ['zone_id' => $zoneId],
            0
        );

        $recentHighSeverityCount = (int)fetchOne(
            $pdo,
            "SELECT COUNT(*)
             FROM incidents
             WHERE zone_id = :zone_id
               AND severity IN ('HIGH', 'CRITICAL')
               AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
            ['zone_id' => $zoneId],
            0
        );

        $incidentRows = fetchAllRows($pdo, "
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
            ORDER BY created_at DESC, incident_id DESC
            LIMIT 5
        ", ['zone_id' => $zoneId]);

        foreach ($incidentRows as $incidentRow) {
            if (severityRank((string)$incidentRow['severity']) > severityRank($overallRisk)) {
                $overallRisk = strtoupper((string)$incidentRow['severity']);
            }
        }
    }

    $riskHeadline = [
        'LOW' => 'Normal Operating Conditions',
        'MEDIUM' => 'Increased Awareness Recommended',
        'HIGH' => 'Heightened Wildlife Activity Detected',
        'CRITICAL' => 'Restrict Non-Essential Outdoor Activity',
    ][$overallRisk] ?? 'Monitoring Active';

    $riskMessage = [
        'LOW' => 'No immediate public safety concerns are recorded for the monitored area.',
        'MEDIUM' => 'Use marked routes and continue checking for fresh incidents in the zone.',
        'HIGH' => 'Review guest movement plans and keep outdoor supervision active.',
        'CRITICAL' => 'Delay non-essential guest movement until the area is confirmed safe.',
    ][$overallRisk] ?? 'Live database data is available for the assigned zone.';

    $summaryBadgeClass = riskBadgeClass($overallRisk);

    $safetyItems = [
        [
            'label' => 'Walking Routes',
            'state' => safetyState('Walking Routes', $overallRisk, $openIncidentCount, $activeAlertCount, $recentHighSeverityCount),
        ],
        [
            'label' => 'Safari Routes',
            'state' => safetyState('Safari Routes', $overallRisk, $openIncidentCount, $activeAlertCount, $recentHighSeverityCount),
        ],
        [
            'label' => 'Outdoor Activities',
            'state' => safetyState('Outdoor Activities', $overallRisk, $openIncidentCount, $activeAlertCount, $recentHighSeverityCount),
        ],
    ];

    $response = [
        'success' => true,
        'profile' => [
            'full_name' => (string)$userRow['full_name'],
            'role_label' => 'Lodge Operator',
            'initials' => initials((string)$userRow['full_name']),
        ],
        'zone' => [
            'zone_id' => $zoneId,
            'zone_name' => $zoneName,
            'description' => (string)($userRow['description'] ?? ''),
            'risk_level' => $overallRisk,
            'zone_risk_level' => $zoneRisk,
            'is_active' => (bool)($userRow['is_active'] ?? true),
            'latitude' => $userRow['latitude'],
            'longitude' => $userRow['longitude'],
        ],
        'stats' => [
            'current_risk' => $overallRisk,
            'recent_activity' => $recentActivityCount,
            'active_alerts' => $activeAlertCount,
            'open_incidents' => $openIncidentCount,
        ],
        'summary' => [
            'badge_label' => $overallRisk,
            'badge_class' => $summaryBadgeClass,
            'headline' => $riskHeadline,
            'message' => $riskMessage,
        ],
        'recent_activity' => array_map(static function (array $row): array {
            return [
                'incident_id' => (int)$row['incident_id'],
                'category' => $row['category'],
                'severity' => strtoupper((string)$row['severity']),
                'description' => $row['description'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'source' => $row['source'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'icon' => activityIcon((string)$row['category'], (string)$row['source']),
            ];
        }, $incidentRows),
        'safety_items' => array_map(static function (array $item): array {
            return [
                'label' => $item['label'],
                'badge' => $item['state']['badge'],
                'badge_class' => $item['state']['class'],
                'description' => $item['state']['description'],
            ];
        }, $safetyItems),
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $throwable) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'dashboard_unavailable',
        'message' => 'Unable to load live operator data from the database.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    error_log('Operator dashboard data error: ' . $throwable->getMessage());
}
