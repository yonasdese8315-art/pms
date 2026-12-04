<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$email = trim($_POST['email'] ?? '');
$type  = trim($_POST['type']  ?? 'staff'); // 'staff' or 'patient'

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
    exit();
}

// Generate a secure token
$token      = bin2hex(random_bytes(32));
$token_hash = hash('sha256', $token);
$expiry     = date('Y-m-d H:i:s', time() + 7200); // 2 hours

try {
    if ($type === 'patient') {
        // Patient portal accounts — now stored in the unified users table (role='patient')
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND role = 'patient' AND is_active = 1"
        );
        $check->execute([$email]);
        if (!$check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'No patient portal account found with that email.']);
            exit();
        }

        $conn->prepare(
            "UPDATE users
             SET reset_token_hash = ?, reset_token_expires_at = ?
             WHERE email = ? AND role = 'patient'"
        )->execute([$token_hash, $expiry, $email]);

        $reset_link = 'http://localhost/pms/reset-password.php?token=' . $token . '&type=patient';

    } else {
        // Staff accounts — role is NOT 'patient'
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND role != 'patient' AND is_active = 1"
        );
        $check->execute([$email]);
        if (!$check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'No active staff account found with that email.']);
            exit();
        }

        $conn->prepare(
            "UPDATE users
             SET reset_token_hash = ?, reset_token_expires_at = ?
             WHERE email = ? AND role != 'patient'"
        )->execute([$token_hash, $expiry, $email]);

        $reset_link = 'http://localhost/pms/reset-password.php?token=' . $token . '&type=staff';
    }

    echo json_encode([
        'status'     => 'success',
        'message'    => 'Reset link generated.',
        'reset_link' => $reset_link
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
