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

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid staff ID.']);
    exit();
}

// Self-guard — admin cannot remove their own account
if ($id === (int)$_SESSION['user_id']) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot remove your own account.']);
    exit();
}

try {
    // Fetch username for audit log before deletion
    $fetch = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
    $fetch->execute([$id]);
    $user = $fetch->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Staff member not found.']);
        exit();
    }

    // Prevent deleting the last admin account — would lock everyone out
    if ($user['role'] === 'admin') {
        $adminCount = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
        if ($adminCount <= 1) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot remove the last administrator account.']);
            exit();
        }
    }

    $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

    auditLog($conn, 'staff.remove', "user #{$id} '{$user['username']}' role '{$user['role']}'");

    echo json_encode(['status' => 'success', 'message' => 'Staff account removed permanently.']);
} catch (PDOException $e) {
    error_log('Remove user error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Could not remove account. Please try again.']);
}
