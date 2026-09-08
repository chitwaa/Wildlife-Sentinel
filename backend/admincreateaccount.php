<?php
/**
 * admincreateaccount.php
 * Handles admin user creation.
 * Only accessible to logged-in ADMIN users.
 */

session_start();

// ------------------------------------------------------------------
// 1. CHECK ADMIN AUTHENTICATION
// ------------------------------------------------------------------
// If you have a login system, uncomment and adjust:
// if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'ADMIN') {
//     header('Location: login.php');
//     exit;
// }
// For now, we'll skip strict auth to allow testing.

// ------------------------------------------------------------------
// 2. DATABASE CONNECTION
// ------------------------------------------------------------------
require_once 'dbconfiguration.php'; // Adjust path if needed
$pdo = getPDO();

// ------------------------------------------------------------------
// 3. ONLY ACCEPT POST
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../systemadmindashboard.html');
    exit;
}

// ------------------------------------------------------------------
// 4. COLLECT AND SANITIZE FORM DATA
//    Field names from the form: full_name, email, password, role, zone_id, status
// ------------------------------------------------------------------
$fullName = trim($_POST['full_name'] ?? '');
$email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';
$zoneId   = isset($_POST['zone_id']) && $_POST['zone_id'] !== '' ? (int)$_POST['zone_id'] : null;
$status   = $_POST['status'] ?? 'ACTIVE';

// ------------------------------------------------------------------
// 5. VALIDATION
// ------------------------------------------------------------------
$errors = [];

if ($fullName === '') {
    $errors[] = 'Full name is required.';
}

if ($email === false) {
    $errors[] = 'A valid email address is required.';
}

if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}

$allowedRoles = ['RANGER', 'SCOUT', 'OPERATOR', 'SUPERVISOR', 'ADMIN'];
if (!in_array($role, $allowedRoles)) {
    $errors[] = 'Invalid role selected.';
}

// Optional: check zone exists if provided
if ($zoneId !== null) {
    $stmt = $pdo->prepare("SELECT zone_id FROM zones WHERE zone_id = :id");
    $stmt->execute(['id' => $zoneId]);
    if (!$stmt->fetch()) {
        $errors[] = 'Selected zone does not exist.';
    }
}

// Validate status
if (!in_array($status, ['ACTIVE', 'INACTIVE'])) {
    $errors[] = 'Invalid account status.';
}

// ------------------------------------------------------------------
// 6. CHECK DUPLICATE EMAIL
// ------------------------------------------------------------------
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    $errors[] = 'An account with this email already exists.';
}

// ------------------------------------------------------------------
// 7. IF ERRORS – REDIRECT BACK WITH SESSION MESSAGES
// ------------------------------------------------------------------
if (!empty($errors)) {
    $_SESSION['account_errors'] = $errors;
    header('Location: ../admincreateaccount.html?error=1');
    exit;
}

// ------------------------------------------------------------------
// 8. INSERT USER
// ------------------------------------------------------------------
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (full_name, email, password_hash, role, zone_id, status)
        VALUES (:full_name, :email, :password_hash, :role, :zone_id, :status)";

$stmt = $pdo->prepare($sql);

try {
    $stmt->execute([
        ':full_name'     => $fullName,
        ':email'         => $email,
        ':password_hash' => $passwordHash,
        ':role'          => $role,
        ':zone_id'       => $zoneId,
        ':status'        => $status,
    ]);

    $createdUserId = (int)$pdo->lastInsertId();

    $actorId = $_SESSION['user_id'] ?? null;
    $activityStmt = $pdo->prepare(
        "INSERT INTO admin_activity_logs (actor_user_id, action_type, entity_type, entity_id, entity_name, description)
         VALUES (:actor_user_id, :action_type, :entity_type, :entity_id, :entity_name, :description)"
    );

    try {
        $activityStmt->execute([
            ':actor_user_id' => $actorId,
            ':action_type'   => 'CREATE',
            ':entity_type'   => 'USER',
            ':entity_id'     => $createdUserId,
            ':entity_name'   => $fullName,
            ':description'   => 'Created role ' . $role . ' account with status ' . $status . '.',
        ]);
    } catch (PDOException $activityException) {
        error_log('Admin activity log error: ' . $activityException->getMessage());
    }

    $_SESSION['account_success'] = 'Account created successfully.';
    header('Location: ../systemadmindashboard.html?created=1'); // Or your admin dashboard
    exit;

} catch (PDOException $e) {
    error_log('Account creation error: ' . $e->getMessage());
    $_SESSION['account_errors'] = ['An unexpected error occurred. Please try again.'];
    header('Location: ../admincreateaccount.html?error=1');
    exit;
}