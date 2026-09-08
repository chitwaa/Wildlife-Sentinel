<?php
/**
 * registeraccount.php
 * Handles user registration with proper validation and redirects.
 */

session_start();

// ------------------------------------------------------------------
// 1. DATABASE CONNECTION
// ------------------------------------------------------------------
require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

// ------------------------------------------------------------------
// 2. ONLY ACCEPT POST
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../registeraccount.html');
    exit;
}

// ------------------------------------------------------------------
// 3. COLLECT FORM DATA (match exact names from your HTML)
// ------------------------------------------------------------------
$fullName    = trim($_POST['fullname'] ?? '');
$email       = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password    = $_POST['password'] ?? '';
$confirmPass = $_POST['confirmPassword'] ?? '';
$role        = $_POST['role'] ?? '';
$zoneId      = isset($_POST['zone_id']) && $_POST['zone_id'] !== '' ? (int)$_POST['zone_id'] : null;
$terms       = isset($_POST['terms']) ? true : false;

// ------------------------------------------------------------------
// 4. VALIDATION - collect all errors into an array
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

if ($password !== $confirmPass) {
    $errors[] = 'Passwords do not match.';
}

$allowedRoles = ['RANGER', 'SCOUT', 'OPERATOR', 'SUPERVISOR', 'ADMIN'];
if (!in_array($role, $allowedRoles)) {
    $errors[] = 'Invalid role selected.';
}

if (!$terms) {
    $errors[] = 'You must accept the Terms of Service.';
}

if ($zoneId !== null) {
    $stmt = $pdo->prepare("SELECT zone_id FROM zones WHERE zone_id = :id");
    $stmt->execute(['id' => $zoneId]);
    if (!$stmt->fetch()) {
        $errors[] = 'Selected zone does not exist.';
    }
}

// ------------------------------------------------------------------
// 5. CHECK DUPLICATE EMAIL
// ------------------------------------------------------------------
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    $errors[] = 'An account with this email already exists.';
}

// ------------------------------------------------------------------
// 6. IF ANY ERRORS - STORE IN SESSION AND REDIRECT BACK
// ------------------------------------------------------------------
if (!empty($errors)) {
    $_SESSION['registration_errors'] = $errors;
    // Redirect back to the form, optionally with a query param for JS
    header('Location: ../registeraccount.html?errors=1');
    exit;
}

// ------------------------------------------------------------------
// 7. INSERT USER (if no errors)
// ------------------------------------------------------------------
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (full_name, email, password_hash, role, zone_id, status)
        VALUES (:full_name, :email, :password_hash, :role, :zone_id, 'ACTIVE')";

$stmt = $pdo->prepare($sql);

try {
    $stmt->execute([
        ':full_name'     => $fullName,
        ':email'         => $email,
        ':password_hash' => $passwordHash,
        ':role'          => $role,
        ':zone_id'       => $zoneId,
    ]);

    // Success – set success message and redirect to login
    $_SESSION['registration_success'] = 'Account created successfully. Please sign in.';
    header('Location: ../login.html?registered=1');
    exit;

} catch (PDOException $e) {
    // Log error internally, redirect with generic message
    error_log('Registration error: ' . $e->getMessage());
    $_SESSION['registration_errors'] = ['An unexpected error occurred. Please try again.'];
    header('Location: ../registeraccount.html?errors=1');
    exit;
}