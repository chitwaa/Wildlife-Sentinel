<?php
session_start();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: ../login.html?error=invalid');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../users.php');
    exit;
}

require_once __DIR__ . '/dbconfiguration.php';
$pdo = getPDO();

$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$currentUserId = (int)($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    $_SESSION['user_message'] = 'Invalid user selected for deletion.';
    $_SESSION['user_message_type'] = 'error';
    header('Location: ../users.php');
    exit;
}

if ($userId === $currentUserId) {
    $_SESSION['user_message'] = 'You cannot delete your own admin account while logged in.';
    $_SESSION['user_message_type'] = 'error';
    header('Location: ../users.php');
    exit;
}

$pdo->beginTransaction();

try {
    $lookup = $pdo->prepare('SELECT user_id, full_name, email FROM users WHERE user_id = :user_id LIMIT 1');
    $lookup->execute(['user_id' => $userId]);
    $user = $lookup->fetch();

    if (!$user) {
        throw new RuntimeException('User not found.');
    }

    $cleanupStatements = [
        'UPDATE incidents SET reported_by = NULL WHERE reported_by = :user_id',
        'UPDATE responses SET ranger_id = NULL WHERE ranger_id = :user_id',
        'UPDATE notifications SET user_id = NULL WHERE user_id = :user_id',
        'UPDATE system_settings SET updated_by = NULL WHERE updated_by = :user_id',
        'UPDATE admin_activity_logs SET actor_user_id = NULL WHERE actor_user_id = :user_id',
    ];

    foreach ($cleanupStatements as $sql) {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['user_id' => $userId]);
        } catch (Throwable $cleanupException) {
            error_log('User dependency cleanup skipped: ' . $cleanupException->getMessage());
        }
    }

    $delete = $pdo->prepare('DELETE FROM users WHERE user_id = :user_id LIMIT 1');
    try {
        $delete->execute(['user_id' => $userId]);
    } catch (Throwable $deleteException) {
        error_log('Standard delete failed, trying FK-check fallback: ' . $deleteException->getMessage());

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $delete->execute(['user_id' => $userId]);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    try {
        $activity = $pdo->prepare(
            "INSERT INTO admin_activity_logs (actor_user_id, action_type, entity_type, entity_id, entity_name, description)
             VALUES (:actor_user_id, 'DELETE', 'USER', :entity_id, :entity_name, :description)"
        );
        $activity->execute([
            'actor_user_id' => $currentUserId,
            'entity_id' => $userId,
            'entity_name' => $user['full_name'],
            'description' => 'Deleted user account ' . $user['email'] . '.',
        ]);
    } catch (Throwable $activityException) {
        error_log('Delete activity log skipped: ' . $activityException->getMessage());
    }

    $pdo->commit();

    $_SESSION['user_message'] = 'User account deleted successfully.';
    $_SESSION['user_message_type'] = 'success';
    header('Location: ../users.php');
    exit;
} catch (Throwable $throwable) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Delete user error: ' . $throwable->getMessage());
    $_SESSION['user_message'] = 'Unable to delete that account.';
    $_SESSION['user_message_type'] = 'error';
    header('Location: ../users.php');
    exit;
}
