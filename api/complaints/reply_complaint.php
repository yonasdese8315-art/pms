<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only admin can reply to complaints
enforcePermission('staff.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$id     = isset($_POST['id'])     ? (int)$_POST['id']       : 0;
$reply  = trim($_POST['reply']    ?? '');
$status = trim($_POST['status']   ?? '');

$allowed_statuses = ['open', 'in_review', 'resolved', 'closed'];

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid complaint ID.']);
    exit();
}
if ($reply === '') {
    echo json_encode(['status' => 'error', 'message' => 'Reply cannot be empty.']);
    exit();
}
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid status value.']);
    exit();
}

try {
    // Verify complaint exists
    $check = $conn->prepare("SELECT id FROM complaints WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Complaint not found.']);
        exit();
    }

    $conn->prepare(
        "UPDATE complaints
         SET admin_reply = ?, status = ?, replied_at = NOW(), replied_by = ?
         WHERE id = ?"
    )->execute([$reply, $status, $_SESSION['user_id'], $id]);

    auditLog($conn, 'complaints.reply', "complaint #{$id} status='{$status}'");

    echo json_encode(['status' => 'success', 'message' => 'Reply submitted successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
