<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only admin can reset staff passwords
enforcePermission('staff.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$user_id  = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$password = $_POST['password'] ?? '';

if ($user_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid user ID.']);
    exit();
}
if (empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password is required.']);
    exit();
}

// Strong password validation
if (strlen($password) < 8) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters.']);
    exit();
}
if (!preg_match('/[A-Z]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one uppercase letter.']);
    exit();
}
if (!preg_match('/[a-z]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one lowercase letter.']);
    exit();
}
if (!preg_match('/[0-9]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one number.']);
    exit();
}
if (!preg_match('/[\W_]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one special character (e.g. @, #, !, $).']);
    exit();
}

try {
    // Verify user exists
    $check = $conn->prepare("SELECT id, username FROM users WHERE id = ?");
    $check->execute([$user_id]);
    $user = $check->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit();
    }

    // Update password
    $conn->prepare("UPDATE users SET password = ? WHERE id = ?")
         ->execute([password_hash($password, PASSWORD_DEFAULT), $user_id]);

    auditLog($conn, 'staff.password_reset', "user #{$user_id} '{$user['username']}'");

    echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
}
