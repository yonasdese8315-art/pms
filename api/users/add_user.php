<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// ONLY admin can manage staff
enforcePermission('staff.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../users.html"); exit();
}

$user = trim($_POST['username']  ?? '');
$pass = trim($_POST['password']  ?? '');
$name = trim($_POST['full_name'] ?? '');
$role = trim($_POST['role']      ?? 'receptionist');
$email = trim($_POST['email']    ?? '');

if (empty($user) || empty($pass) || empty($name) || empty($email)) {
    header("Location: ../../users.html?error=missing_fields"); exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../../users.html?error=invalid_email"); exit();
}

// Strong password validation
if (strlen($pass) < 8) {
    header("Location: ../../users.html?error=password_too_short"); exit();
}
if (!preg_match('/[A-Z]/', $pass)) {
    header("Location: ../../users.html?error=password_no_upper"); exit();
}
if (!preg_match('/[a-z]/', $pass)) {
    header("Location: ../../users.html?error=password_no_lower"); exit();
}
if (!preg_match('/[0-9]/', $pass)) {
    header("Location: ../../users.html?error=password_no_digit"); exit();
}
if (!preg_match('/[\W_]/', $pass)) {
    header("Location: ../../users.html?error=password_no_special"); exit();
}

$allowed_roles = ['admin','doctor','receptionist','pharmacist','lab_technician'];
if (!in_array($role, $allowed_roles)) {
    header("Location: ../../users.html?error=invalid_role"); exit();
}

try {
    $conn->prepare("INSERT INTO users (username, password, full_name, role, email) VALUES (?, ?, ?, ?, ?)")
         ->execute([$user, password_hash($pass, PASSWORD_DEFAULT), $name, $role, $email]);

    auditLog($conn, 'staff.add', "new user '{$user}' role '{$role}'");

    header("Location: ../../users.html?status=created"); exit();
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        header("Location: ../../users.html?error=username_exists"); exit();
    }
    die("Error: " . $e->getMessage());
}
