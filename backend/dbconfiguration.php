<?php
/**
 * dbconfiguration.php
 *
 * Central database configuration for Wildlife Sentinel.
 * Provides a single place to manage DB credentials and
 * a function to obtain a PDO connection.
 *
 * Usage:
 *   require_once 'config/dbconfiguration.php';
 *   $pdo = getPDO();
 */

// ------------------------------------------------------------------
// 1. DATABASE SETTINGS
// ------------------------------------------------------------------
// In a real production environment, these should be loaded
// from environment variables or a separate untracked file.

const DB_HOST = 'localhost';
const DB_NAME = 'wildlife_sentinel';
const DB_USER = 'root';
const DB_PASS = '';               // Change to your MySQL password
const DB_CHARSET = 'utf8mb4';

// ------------------------------------------------------------------
// 2. OPTIONAL: SETTINGS THAT CAN BE OVERRIDDEN
// 3. GET A PDO CONNECTION
// ------------------------------------------------------------------
/**
 * Returns a shared PDO instance.
 * It creates a connection on first call and reuses it,
 * avoiding multiple connections during a single request.
 */
function getPDO() : PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {

            die('Database connection failed: ' . $e->getMessage());
        }
    }

    return $pdo;
}