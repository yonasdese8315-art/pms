<?php
/**
 * Patient Password Reset by Patient ID + Phone Number
 * ─────────────────────────────────────────────────────
 * Used when the patient has no real email on file (account was created
 * by the receptionist with a placeholder address).
 *
 * Verification: patient_id + phone number must match the patients table.
 * On success: sets a new password directly in the unified users table.
 */
ob_start();
require_once '../../config/db.php';
ob_end_clean();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id   = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$phone        = trim($_POST['phone']        ?? '');
$new_password = $_POST['new_password']      ?? '';   // do NOT trim — preserve exact password
$confirm      = $_POST['confirm_password']  ?? '';

// ── Validation ───────────────────────────────────────────────────────────────
if ($patient_id <= 0 || empty($phone)) {
    echo json_encode(['status' => 'error', 'message' => 'Patient ID and phone number are required.']);
    exit();
}
if (empty($new_password)) {
    echo json_encode(['status' => 'error', 'message' => 'New password is required.']);
    exit();
}
if (strlen($new_password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']);
    exit();
}
if ($new_password !== $confirm) {
    echo json_encode(['status' => 'error', 'message' => 'Passwords do not match.']);
    exit();
}

// Normalise phone: strip spaces, dashes, parentheses for flexible matching
function normalisePhone(string $p): string {
    return preg_replace('/[\s\-\(\)\.]+/', '', $p);
}

$phone_normalised = normalisePhone($phone);

try {
    // Find patient by ID and confirm they have a portal account in users table
    $check = $conn->prepare(
        "SELECT p.id, p.phone, u.id AS user_id, u.username
         FROM patients p
         JOIN users u ON u.patient_id = p.id AND u.role = 'patient'
         WHERE p.id = ?"
    );
    $check->execute([$patient_id]);
    $row = $check->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'No account found matching that Patient ID and phone number. Please check your details or contact reception.'
        ]);
        exit();
    }

    // Compare normalised phone numbers so formatting differences don't block the reset
    $stored_normalised = normalisePhone($row['phone'] ?? '');
    if ($stored_normalised === '' || $phone_normalised !== $stored_normalised) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'No account found matching that Patient ID and phone number. Please check your details or contact reception.'
        ]);
        exit();
    }

    // Hash and save the new password in the unified users table
    $hashed = password_hash($new_password, PASSWORD_BCRYPT);
    $update = $conn->prepare(
        "UPDATE users SET password = ? WHERE id = ?"
    );
    $update->execute([$hashed, $row['user_id']]);

    if ($update->rowCount() === 0) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Password could not be updated. Please contact reception.'
        ]);
        exit();
    }

    echo json_encode([
        'status'   => 'success',
        'message'  => 'Password reset successfully. You can now log in with your new password.',
        'username' => $row['username']
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
