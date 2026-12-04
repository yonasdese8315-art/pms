<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Receptionist creates patient portal accounts and hands credentials to patient
enforcePermission('patients.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$email      = trim($_POST['email']    ?? '');
$password   = trim($_POST['password'] ?? '');

if ($patient_id <= 0 || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Patient ID, email and password are required.']);
    exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
    exit();
}
if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']);
    exit();
}

try {
    // Verify patient exists
    $check = $conn->prepare("SELECT id, name FROM patients WHERE id = ?");
    $check->execute([$patient_id]);
    $patient = $check->fetch(PDO::FETCH_ASSOC);
    if (!$patient) {
        echo json_encode(['status' => 'error', 'message' => "Patient ID #{$patient_id} not found."]);
        exit();
    }

    // Check for existing portal account in the unified users table
    $dup = $conn->prepare("SELECT id FROM users WHERE patient_id = ? AND role = 'patient'");
    $dup->execute([$patient_id]);
    if ($dup->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'This patient already has a portal account.']);
        exit();
    }

    // Auto-generate username: first word of name + patient_id
    $firstName = strtolower(explode(' ', $patient['name'])[0]);
    $username  = preg_replace('/[^a-z0-9]/', '', $firstName) . $patient_id;

    $conn->prepare(
        "INSERT INTO users (patient_id, email, username, password, full_name, role, is_active)
         VALUES (?, ?, ?, ?, ?, 'patient', 1)"
    )->execute([
        $patient_id,
        $email,
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        $patient['name']
    ]);

    auditLog($conn, 'patient_account.create', "patient #{$patient_id} username '{$username}'");

    echo json_encode([
        'status'   => 'success',
        'username' => $username,
        'message'  => "Portal account created. Username: {$username}"
    ]);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['status' => 'error', 'message' => 'Email already registered to another account.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
