<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Method not allowed"]); exit();
}

$patient_id = intval($_POST['patient_id'] ?? 0);
$reg_token  = strtoupper(trim($_POST['reg_token'] ?? ''));
$email      = trim($_POST['email']      ?? '');
$password   = $_POST['password']   ?? '';  // do NOT trim — preserve exact password

if (!$patient_id || empty($reg_token) || empty($email) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields are required."]); exit();
}
if (strlen($password) < 6) {
    echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters."]); exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email address."]); exit();
}

try {
    // Fetch patient and their one-time token
    $check = $conn->prepare("SELECT id, name, reg_token FROM patients WHERE id = ?");
    $check->execute([$patient_id]);
    $patient = $check->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        echo json_encode(["status" => "error", "message" => "Invalid Patient ID or registration token. Please check your slip or contact reception."]); exit();
    }

    // Token must exist and match (case-insensitive, trimmed)
    if (empty($patient['reg_token']) || strtoupper($patient['reg_token']) !== $reg_token) {
        echo json_encode(["status" => "error", "message" => "Invalid Patient ID or registration token. Please check your slip or contact reception."]); exit();
    }

    // Check if patient already has a portal account in the unified users table
    $dup = $conn->prepare("SELECT id FROM users WHERE patient_id = ? AND role = 'patient'");
    $dup->execute([$patient_id]);
    if ($dup->fetch()) {
        echo json_encode(["status" => "error", "message" => "A portal account already exists for this Patient ID. If you forgot your password, use the Forgot Password link."]); exit();
    }

    $username = explode('@', $email)[0] . $patient_id; // e.g. john42
    $hashed   = password_hash($password, PASSWORD_DEFAULT);

    // Create the portal account in the unified users table
    $conn->prepare(
        "INSERT INTO users (patient_id, email, username, password, full_name, role, is_active)
         VALUES (?, ?, ?, ?, ?, 'patient', 1)"
    )->execute([$patient_id, $email, $username, $hashed, $patient['name']]);

    // Delete the token immediately — single use, cannot be reused by anyone
    $conn->prepare("UPDATE patients SET reg_token = NULL WHERE id = ?")
         ->execute([$patient_id]);

    echo json_encode(["status" => "success", "username" => $username]);

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(["status" => "error", "message" => "Email already registered."]);
    } else {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
