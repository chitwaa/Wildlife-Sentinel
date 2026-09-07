<?php
/**
 * login.php
 *
 * Authenticates a user and redirects to the appropriate dashboard
 * based on their role.
 *
 * Uses PDO prepared statements and sessions.
 */

// Start session
session_start();

// =========================================================
// 1. DATABASE CONNECTION
// =========================================================
require_once 'dbconfiguration.php';
$pdo = getPDO();

// =========================================================
// 2. ONLY ACCEPT POST
// =========================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

// =========================================================
// 3. GET AND SANITIZE INPUT
// =========================================================
$email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';

// =========================================================
// 4. VALIDATE INPUT
// =========================================================
if ($email === false || $password === '') {
    // Simple error – you can redirect back with a message
    header('Location: login.html?error=1');
    exit;
}

// =========================================================
// 5. CHECK CREDENTIALS IN DATABASE
// =========================================================
$stmt = $pdo->prepare("SELECT user_id, full_name, email, password_hash, role, status
                       FROM users WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

// =========================================================
// 6. VERIFY PASSWORD AND ACCOUNT STATUS
// =========================================================
if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: login.html?error=1');
    exit;
}

if ($user['status'] !== 'ACTIVE') {
    header('Location: login.html?error=inactive');
    exit;
}

// =========================================================
// 7. STORE SESSION DATA
// =========================================================
$_SESSION['user_id']    = $user['user_id'];
$_SESSION['full_name']  = $user['full_name'];
$_SESSION['email']      = $user['email'];
$_SESSION['role']       = $user['role'];
$_SESSION['logged_in']  = true;

// =========================================================
// 8. REDIRECT BASED ON ROLE
// =========================================================
$redirectUrl = getDashboardUrl($user['role']);

// Use a safe redirect header
header("Location: " . $redirectUrl);
exit;

// =========================================================
// 9. HELPER: MAP ROLE TO DASHBOARD URL
// =========================================================
function getDashboardUrl($role) {
    // Map each role to its dashboard file.
    // Adjust paths if your files are in subfolders.
    $dashboards = [
        'RANGER'     => '../rangerdashboard.html',
        'SCOUT'      => '../scoutdashboard.html',
        'OPERATOR'   => '../operatordashboard.html',
        'SUPERVISOR' => '../supervisordashboard.html',
        'ADMIN'      => '../systemadmindashboard.html',
    ];

    // Fallback to login if role is unknown
    return $dashboards[$role] ?? 'login.html';
}