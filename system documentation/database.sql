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

    reported_by INT NOT NULL,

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
        REFERENCES users(user_id),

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

    user_id INT NOT NULL,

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
        ON DELETE CASCADE,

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

    ranger_id INT NOT NULL,

    action VARCHAR(255) NOT NULL,

    notes TEXT,

    responded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (alert_id)
        REFERENCES alerts(alert_id)
        ON DELETE CASCADE,

    FOREIGN KEY (ranger_id)
        REFERENCES users(user_id)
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