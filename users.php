<?php
session_start();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: login.html?error=invalid');
    exit;
}

$message = $_SESSION['user_message'] ?? '';
$messageType = $_SESSION['user_message_type'] ?? 'info';
unset($_SESSION['user_message'], $_SESSION['user_message_type']);

require_once __DIR__ . '/backend/dbconfiguration.php';
$pdo = getPDO();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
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

    return strtoupper($letters ?: 'U');
}

$stmt = $pdo->query("\n    SELECT u.user_id, u.full_name, u.email, u.role, u.status, u.created_at, z.zone_name\n    FROM users u\n    LEFT JOIN zones z ON z.zone_id = u.zone_id\n    ORDER BY u.created_at DESC, u.user_id DESC\n");
$users = $stmt->fetchAll();

$statusCounts = [
    'ACTIVE' => 0,
    'INACTIVE' => 0,
];

foreach ($users as $user) {
    $status = strtoupper((string)$user['status']);
    if (isset($statusCounts[$status])) {
        $statusCounts[$status]++;
    }
}

$roleCounts = [];
foreach ($users as $user) {
    $role = strtoupper((string)$user['role']);
    $roleCounts[$role] = ($roleCounts[$role] ?? 0) + 1;
}

function badgeClass(string $status): string
{
    return $status === 'ACTIVE' ? 'badge-success' : 'badge-danger';
}

function messageClass(string $type): string
{
    if ($type === 'success') {
        return 'badge-success';
    }

    if ($type === 'error') {
        return 'badge-danger';
    }

    return 'badge-info';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="systemadmindashboard.html" class="brand">
                <span class="brand-icon">🛡️</span>
                <span>Wildlife Sentinel</span>
            </a>
            <div class="nav-links">
                <a href="systemadmindashboard.html" class="nav-link">Dashboard</a>
                <a href="users.php" class="nav-link active">Users</a>
                <a href="zones.php" class="nav-link">Zones</a>
                <a href="settings.php" class="nav-link">Settings</a>
            </div>
            <div class="nav-actions">
                <a class="btn btn-primary btn-sm" href="admincreateaccount.html">Create User</a>
            </div>
        </div>
    </nav>

    <main class="page">
        <div class="container">
            <header class="dashboard-header">
                <div>
                    <span class="badge badge-info">USER MANAGEMENT</span>
                    <h1>Manage Users</h1>
                    <p class="text-muted">All accounts are pulled from the database and shown with their assigned role, zone, and status.</p>
                </div>
            </header>

            <?php if ($message !== ''): ?>
                <section class="card users-message-card">
                    <div class="card-body">
                        <span class="badge <?php echo messageClass($messageType); ?>"><?php echo h(strtoupper($messageType)); ?></span>
                        <span class="text-small text-muted users-message-text"><?php echo h((string)$message); ?></span>
                    </div>
                </section>
            <?php endif; ?>

            <section class="stats-grid admin-stat-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?php echo count($users); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-value"><?php echo (int)$statusCounts['ACTIVE']; ?></div>
                    <div class="stat-label">Active Accounts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⛔</div>
                    <div class="stat-value"><?php echo (int)$statusCounts['INACTIVE']; ?></div>
                    <div class="stat-label">Inactive Accounts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏷️</div>
                    <div class="stat-value"><?php echo count($roleCounts); ?></div>
                    <div class="stat-label">Assigned Roles</div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">User Directory</h2>
                        <p class="card-subtitle">Manage role assignments and review account status.</p>
                    </div>
                    <a href="admincreateaccount.html" class="btn btn-outline btn-sm">Add User</a>
                </div>

                <div class="admin-user-list">
                    <?php if (empty($users)): ?>
                        <div class="text-small text-muted">No users found in the database.</div>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <div class="admin-user-row">
                                <div class="admin-user-icon"><?php echo h(initials((string)$user['full_name'])); ?></div>
                                <div class="admin-user-info">
                                    <strong><?php echo h((string)$user['full_name']); ?></strong>
                                    <span class="text-small text-muted"><?php echo h((string)$user['email']); ?></span>
                                    <span class="text-small text-muted">Zone: <?php echo h((string)($user['zone_name'] ?? 'Unassigned')); ?></span>
                                </div>
                                <div class="admin-user-count admin-user-actions">
                                    <span class="badge badge-info"><?php echo h((string)$user['role']); ?></span>
                                    <span class="badge <?php echo badgeClass((string)$user['status']); ?>"><?php echo h((string)$user['status']); ?></span>
                                    <form action="backend/deleteuser.php" method="post" onsubmit="return confirm('Delete this user account? This cannot be undone.');" class="admin-user-delete-form">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$user['user_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" <?php echo ((int)$user['user_id'] === (int)($_SESSION['user_id'] ?? 0)) ? 'disabled' : ''; ?>>Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
