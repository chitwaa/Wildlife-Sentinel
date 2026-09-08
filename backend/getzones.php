<?php
/**
 * getzones.php
 * Returns all active zones from the database as JSON
 */

header('Content-Type: application/json');

require_once __DIR__ . '/dbconfiguration.php';

try {
    $pdo = getPDO();
    
    $stmt = $pdo->query("
        SELECT zone_id, zone_name, description, latitude, longitude, risk_level, is_active
        FROM zones
        WHERE is_active = TRUE
        ORDER BY zone_id ASC
    ");
    
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'zones' => $zones
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
