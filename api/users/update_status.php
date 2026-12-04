<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('staff.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$id        = isset($_POST['id'])        ? (int)$_POST['id']        : 0;
$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : -1;

if ($id <= 0 || !in_array($is_active, [0, 1])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID or status value.']);
    exit();
}

// Self-guard — admin cannot deactivate their own account
if ($id === (int)$_SESSION['user_id']) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot deactivate your own account.']);
    exit();
}

try {
    // Fetch username for audit log
    $fetch = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $fetch->execute([$id]);
    $user = $fetch->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Staff member not found.']);
        exit();
    }

    $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?")
         ->execute([$is_active, $id]);

    $action  = $is_active === 1 ? 'staff.reactivate' : 'staff.deactivate';
    $message = $is_active === 1 ? 'Staff account reactivated.' : 'Staff account deactivated.';

    auditLog($conn, $action, "user #{$id} '{$user['username']}'");

    echo json_encode(['status' => 'success', 'message' => $message]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
