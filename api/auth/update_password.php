<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$token    = trim($_POST['token']    ?? '');
$type     = trim($_POST['type']     ?? 'staff');
$password = $_POST['password'] ?? '';  // do NOT trim — preserve exact password

if (empty($token) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    exit();
}
// Strong password: min 8 chars, uppercase, lowercase, digit, special character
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

$token_hash   = hash('sha256', $token);
$new_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // All accounts (staff and patient) now live in the same users table.
    // We use the role to distinguish patient vs staff, but the query is the same.
    if ($type === 'patient') {
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = ? AND reset_token_expires_at > NOW() AND role = 'patient'"
        );
    } else {
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = ? AND reset_token_expires_at > NOW() AND role != 'patient'"
        );
    }
    $check->execute([$token_hash]);
    if (!$check->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Reset link is invalid or has expired.']);
        exit();
    }

    // Update password and clear token — works for both staff and patient
    $conn->prepare(
        "UPDATE users
         SET password = ?, reset_token_hash = NULL, reset_token_expires_at = NULL
         WHERE reset_token_hash = ?"
    )->execute([$new_password, $token_hash]);

    echo json_encode([
        'status'   => 'success',
        'message'  => 'Password updated successfully.',
        'redirect' => 'login.php'
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
