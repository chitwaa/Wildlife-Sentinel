CREATE DATABASE IF NOT EXISTS wildlife_sentinel;

USE wildlife_sentinel;


-- =========================================================
-- 1. ZONES
-- Defines the areas where wildlife activity is monitored
-- =========================================================

CREATE TABLE zones (
    zone_id INT AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(100) NOT NULL,
    description TEXT,

    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),

    risk_level ENUM(
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL'
    ) DEFAULT 'LOW',

    is_active BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default zones
INSERT INTO zones (zone_id, zone_name, description, latitude, longitude, risk_level, is_active) VALUES
(1, 'North Sector', 'Northern conservation area with diverse wildlife habitats', -1.286389, 36.817223, 'MEDIUM', TRUE),
(2, 'East Corridor', 'Wildlife migration corridor along eastern boundary', -1.350000, 37.000000, 'LOW', TRUE),
(3, 'West Reserve', 'Protected western reserve with critical breeding grounds', -1.500000, 35.500000, 'HIGH', TRUE),
(4, 'Central Valley', 'Central valley with high human-wildlife interaction', -1.000000, 36.500000, 'MEDIUM', TRUE),
(5, 'Coastal Wetlands', 'Coastal wetlands ecosystem important for waterfowl', -4.000000, 39.000000, 'LOW', TRUE);


-- =========================================================
-- 2. USERS
-- Everyone who uses the system
-- =========================================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,

    full_name VARCHAR(150) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,

    password_hash VARCHAR(255) NOT NULL,

    role ENUM(
        'RANGER',
        'SCOUT',
        'OPERATOR',
        'SUPERVISOR',
        'ADMIN'
    ) NOT NULL,

    zone_id INT NULL,

    status ENUM(
        'ACTIVE',
        'INACTIVE'
    ) DEFAULT 'ACTIVE',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (zone_id)
        REFERENCES zones(zone_id)
        ON DELETE SET NULL
);


-- =========================================================
-- 3. INCIDENTS
-- The actual event that happened
-- =========================================================

CREATE TABLE incidents (
    incident_id INT AUTO_INCREMENT PRIMARY KEY,

    reported_by INT NULL,

    zone_id INT NOT NULL,

    category ENUM(
        'POACHING',
        'ANIMAL_DISTRESS',
        'HUMAN_WILDLIFE_CONFLICT',
        'ENVIRONMENTAL',
        'SUSPICIOUS_ACTIVITY'
    ) NOT NULL,

    severity ENUM(
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL'
    ) DEFAULT 'LOW',

    description TEXT,

    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),

    image_url VARCHAR(500),

    status ENUM(
        'OPEN',
        'INVESTIGATING',
        'RESOLVED'
    ) DEFAULT 'OPEN',

    source ENUM(
        'SCOUT',
        'RANGER',
        'AI',
        'SENSOR',
        'SIMULATION'
    ) DEFAULT 'SCOUT',

    is_simulated BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (reported_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL,

    FOREIGN KEY (zone_id)
        REFERENCES zones(zone_id)
);


-- =========================================================
-- 4. ALERTS
-- An alert is generated from an incident
-- =========================================================

CREATE TABLE alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,

    incident_id INT NOT NULL,

    alert_type VARCHAR(100) NOT NULL,

    severity ENUM(
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL'
    ) NOT NULL,

    status ENUM(
        'NEW',
        'ACKNOWLEDGED',
        'RESPONDED',
        'CLOSED'
    ) DEFAULT 'NEW',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (incident_id)
        REFERENCES incidents(incident_id)
        ON DELETE CASCADE
);


-- =========================================================
-- 5. NOTIFICATIONS
-- Messages sent to users about alerts
-- =========================================================

CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,

    alert_id INT NOT NULL,

    message TEXT NOT NULL,

    channel ENUM(
        'APP',
        'SMS'
    ) DEFAULT 'APP',

    is_read BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL,

    FOREIGN KEY (alert_id)
        REFERENCES alerts(alert_id)
        ON DELETE CASCADE
);


-- =========================================================
-- 6. RESPONSES
-- Records what a ranger did after receiving an alert
-- =========================================================

CREATE TABLE responses (
    response_id INT AUTO_INCREMENT PRIMARY KEY,

    alert_id INT NOT NULL,

    ranger_id INT NULL,

    action VARCHAR(255) NOT NULL,

    notes TEXT,

    responded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (alert_id)
        REFERENCES alerts(alert_id)
        ON DELETE CASCADE,

    FOREIGN KEY (ranger_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);


-- =========================================================
-- 7. SYSTEM SETTINGS
-- Admin-configurable thresholds and system configuration
-- =========================================================

CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,

    setting_name VARCHAR(100) NOT NULL UNIQUE,

    setting_value VARCHAR(255) NOT NULL,

    description TEXT,

    updated_by INT NULL,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (updated_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);


-- =========================================================
-- 8. ALERT RULES
-- System alert thresholds shown on the admin dashboard
-- =========================================================

CREATE TABLE alert_rules (
    rule_id INT AUTO_INCREMENT PRIMARY KEY,

    rule_name VARCHAR(150) NOT NULL,

    description TEXT,

    severity ENUM(
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL'
    ) NOT NULL DEFAULT 'HIGH',

    threshold_value DECIMAL(10,2) NULL,

    is_active BOOLEAN DEFAULT TRUE,

    created_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (created_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);


-- =========================================================
-- 9. DATA SOURCES
-- Simulated and external feeds displayed on the admin dashboard
-- =========================================================

CREATE TABLE data_sources (
    source_id INT AUTO_INCREMENT PRIMARY KEY,

    source_name VARCHAR(150) NOT NULL,

    source_type ENUM(
        'SIMULATED',
        'SENSOR',
        'API',
        'MANUAL'
    ) NOT NULL DEFAULT 'SIMULATED',

    status ENUM(
        'ACTIVE',
        'WARNING',
        'OFFLINE'
    ) NOT NULL DEFAULT 'ACTIVE',

    last_sync_at TIMESTAMP NULL DEFAULT NULL,

    details TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


-- =========================================================
-- 10. ADMIN ACTIVITY LOGS
-- Tracks recent administrative actions for the dashboard
-- =========================================================

CREATE TABLE admin_activity_logs (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,

    actor_user_id INT NULL,

    action_type VARCHAR(100) NOT NULL,

    entity_type VARCHAR(100) NOT NULL,

    entity_id INT NULL,

    entity_name VARCHAR(150) NULL,

    description TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (actor_user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);


-- =========================================================
-- INDEXES
-- Improve searching/filtering as the database grows
-- =========================================================

CREATE INDEX idx_users_role
ON users(role);

CREATE INDEX idx_users_zone
ON users(zone_id);

CREATE INDEX idx_incidents_zone
ON incidents(zone_id);

CREATE INDEX idx_incidents_status
ON incidents(status);

CREATE INDEX idx_incidents_category
ON incidents(category);

CREATE INDEX idx_incidents_created
ON incidents(created_at);

CREATE INDEX idx_alerts_status
ON alerts(status);

CREATE INDEX idx_alerts_created
ON alerts(created_at);

CREATE INDEX idx_notifications_user
ON notifications(user_id);

CREATE INDEX idx_responses_ranger
ON responses(ranger_id);

CREATE INDEX idx_alert_rules_active
ON alert_rules(is_active);

CREATE INDEX idx_alert_rules_created
ON alert_rules(created_at);

CREATE INDEX idx_data_sources_status
ON data_sources(status);

CREATE INDEX idx_data_sources_created
ON data_sources(created_at);

CREATE INDEX idx_admin_activity_created
ON admin_activity_logs(created_at);

CREATE INDEX idx_admin_activity_actor
ON admin_activity_logs(actor_user_id);