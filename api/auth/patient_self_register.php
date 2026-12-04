<?php
/**
 * Patient Self-Registration
 * Fields: name, username, phone, gender, email, password
 * Creates a patients record + a users row (role='patient') linked via patient_id.
 * Auto-logs in and returns patient_id + username.
 */
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']); exit();
}

$name     = trim($_POST['name']     ?? '');
$username = trim($_POST['username'] ?? '');
$phone    = trim($_POST['phone']    ?? '');
$gender   = trim($_POST['gender']   ?? 'Male');
$password = $_POST['password'] ?? '';  // do NOT trim — preserve exact password
$email    = trim($_POST['email']    ?? '');

// ── Validation ──────────────────────────────────────────────────────────────
if (empty($name) || empty($username) || empty($phone) || empty($password) || empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Name, email, username, phone and password are required.']); exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']); exit();
}
if (strlen($username) < 3) {
    echo json_encode(['status' => 'error', 'message' => 'Username must be at least 3 characters.']); exit();
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    echo json_encode(['status' => 'error', 'message' => 'Username can only contain letters, numbers and underscores.']); exit();
}
// Validate Ethiopian phone number
$phone_clean = preg_replace('/\s+/', '', $phone);
if (!preg_match('/^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$/', $phone_clean)) {
    echo json_encode(['status' => 'error', 'message' => 'Phone must be a valid Ethiopian number (e.g. 0912345678 or +251912345678).']); exit();
}
$phone = $phone_clean;
if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']); exit();
}
if (!preg_match('/[A-Z]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one uppercase letter.']); exit();
}
if (!preg_match('/[a-z]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one lowercase letter.']); exit();
}
if (!preg_match('/[0-9]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one number.']); exit();
}
if (!preg_match('/[\W_]/', $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password must contain at least one special character (e.g. @, #, !, $).']); exit();
}
$allowed_genders = ['Male', 'Female'];
if (!in_array($gender, $allowed_genders)) $gender = 'Male';

try {
    // Check username not already taken in the unified users table
    $dup = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $dup->execute([$username]);
    if ($dup->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Username already taken. Please choose another.']); exit();
    }

    $conn->beginTransaction();

    // 1. Create patient clinical record
    $conn->prepare(
        "INSERT INTO patients (name, gender, phone, status) VALUES (?, ?, ?, 'active')"
    )->execute([$name, $gender, $phone]);

    $patient_id = (int)$conn->lastInsertId();

    // 2. Create portal account in the unified users table (role = 'patient')
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $conn->prepare(
        "INSERT INTO users (patient_id, email, username, password, full_name, role, is_active)
         VALUES (?, ?, ?, ?, ?, 'patient', 1)"
    )->execute([$patient_id, $email, $username, $hashed, $name]);

    $conn->commit();

    // 3. Auto-login
    session_regenerate_id(true);
    $_SESSION['patient_id']   = $patient_id;
    $_SESSION['patient_name'] = $name;
    $_SESSION['patient_user'] = $username;

    echo json_encode([
        'status'     => 'success',
        'patient_id' => $patient_id,
        'username'   => $username,
        'message'    => "Registration successful!"
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    if ($e->getCode() == 23000) {
        echo json_encode(['status' => 'error', 'message' => 'Username or email already taken. Please choose another.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Registration failed. Please try again.']);
    }
}
