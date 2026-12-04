<?php
/**
 * Update Patient Portal Credentials
 * Allows a logged-in patient to change their username, email and/or password.
 * Requires current password to confirm identity before any change.
 */
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Must be logged in as a patient
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id   = (int)$_SESSION['patient_id'];
$current_pass = $_POST['current_password'] ?? '';  // do NOT trim passwords
$new_username = trim($_POST['new_username']     ?? '');
$new_password = $_POST['new_password']     ?? '';  // do NOT trim
$confirm_pass = $_POST['confirm_password'] ?? '';  // do NOT trim
$new_email    = trim($_POST['new_email']        ?? '');

// At least one thing must be changing
if (empty($new_username) && empty($new_password) && empty($new_email)) {
    echo json_encode(['status' => 'error', 'message' => 'Provide a new username, email, or password to update.']);
    exit();
}

// Current password is always required
if (empty($current_pass)) {
    echo json_encode(['status' => 'error', 'message' => 'Current password is required to make changes.']);
    exit();
}

try {
    // Fetch current account from unified users table
    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE patient_id = ? AND role = 'patient'"
    );
    $stmt->execute([$patient_id]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found.']);
        exit();
    }

    // Verify current password
    if (!password_verify($current_pass, $account['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
        exit();
    }

    // ── Validate new username ────────────────────────────────────────────────
    if (!empty($new_username)) {
        if (strlen($new_username) < 3) {
            echo json_encode(['status' => 'error', 'message' => 'Username must be at least 3 characters.']);
            exit();
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $new_username)) {
            echo json_encode(['status' => 'error', 'message' => 'Username can only contain letters, numbers and underscores.']);
            exit();
        }
        // Check not already taken by someone else
        $dup = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $dup->execute([$new_username, $account['id']]);
        if ($dup->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'That username is already taken. Please choose another.']);
            exit();
        }
    }

    // ── Validate new email ───────────────────────────────────────────────────
    if (!empty($new_email)) {
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
            exit();
        }
        // Check not already taken by someone else
        $dupEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $dupEmail->execute([$new_email, $account['id']]);
        if ($dupEmail->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'That email is already registered to another account.']);
            exit();
        }
    }

    // ── Validate new password ────────────────────────────────────────────────
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            echo json_encode(['status' => 'error', 'message' => 'New password must be at least 6 characters.']);
            exit();
        }
        if ($new_password !== $confirm_pass) {
            echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
            exit();
        }
    }

    // ── Build update query dynamically ──────────────────────────────────────
    $fields = [];
    $params = [];

    if (!empty($new_username)) {
        $fields[] = 'username = ?';
        $params[]  = $new_username;
    }
    if (!empty($new_email)) {
        $fields[] = 'email = ?';
        $params[]  = $new_email;
    }
    if (!empty($new_password)) {
        $fields[] = 'password = ?';
        $params[]  = password_hash($new_password, PASSWORD_DEFAULT);
    }

    $params[] = $account['id'];
    $conn->prepare(
        "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?"
    )->execute($params);

    // Update session username if it changed
    if (!empty($new_username)) {
        $_SESSION['patient_user'] = $new_username;
    }

    $changed = [];
    if (!empty($new_username)) $changed[] = 'username';
    if (!empty($new_email))    $changed[] = 'email';
    if (!empty($new_password)) $changed[] = 'password';

    echo json_encode([
        'status'   => 'success',
        'message'  => ucfirst(implode(', ', $changed)) . ' updated successfully.',
        'username' => $new_username ?: $account['username']
    ]);

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['status' => 'error', 'message' => 'Username or email already taken.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
