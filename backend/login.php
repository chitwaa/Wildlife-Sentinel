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

function redirectToLogin(?string $error = null): void
{
    $location = '../login.html';

    if ($error !== null && $error !== '') {
        $location .= '?error=' . rawurlencode($error);
    }

    header('Location: ' . $location);
    exit;
}

// =========================================================
// 1. DATABASE CONNECTION
// =========================================================
require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

// =========================================================
// 2. ONLY ACCEPT POST
// =========================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToLogin();
}

// =========================================================
// 3. GET AND SANITIZE INPUT
// =========================================================
$emailRaw = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$email    = filter_var(strtolower($emailRaw), FILTER_VALIDATE_EMAIL);

// =========================================================
// 4. VALIDATE INPUT
// =========================================================
if ($email === false || $password === '') {
    redirectToLogin('invalid');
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
    redirectToLogin('invalid');
}

if ($user['status'] !== 'ACTIVE') {
    redirectToLogin('inactive');
}

$role = strtoupper(trim((string)$user['role']));

$redirectUrl = getDashboardUrl($role);

if ($redirectUrl === null) {
    redirectToLogin('role');
}

// =========================================================
// 7. STORE SESSION DATA
// =========================================================
session_regenerate_id(true);

$_SESSION['user_id']    = $user['user_id'];
$_SESSION['full_name']  = $user['full_name'];
$_SESSION['email']      = $user['email'];
$_SESSION['role']       = $role;
$_SESSION['logged_in']  = true;

// =========================================================
// 8. REDIRECT BASED ON ROLE
// =========================================================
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
        'OPERATOR'   => '../operatordashboard.php',
        'SUPERVISOR' => '../supervisordashboard.html',
        'ADMIN'      => '../systemadmindashboard.html',
    ];

    return $dashboards[$role] ?? null;
}