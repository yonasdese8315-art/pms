<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('patients.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST only.']);
    exit();
}

$name = trim($_POST['name'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$gender = trim($_POST['gender'] ?? 'Male');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$bloodGroup = trim($_POST['blood_group'] ?? '');
$emergencyContact = trim($_POST['emergency_contact'] ?? '');
$allergies = trim($_POST['allergies'] ?? '');
$isWalkin = isset($_POST['is_walkin']) && $_POST['is_walkin'] ? 1 : 0;

if (!$name) {
    echo json_encode(['status' => 'error', 'message' => 'Patient name is required.']);
    exit();
}
if (strlen($name) > 100) {
    echo json_encode(['status' => 'error', 'message' => 'Name too long.']);
    exit();
}

if (!in_array($gender, ['Male', 'Female'])) $gender = 'Male';

if ($dob) {
    $dobTs = strtotime($dob);
    if (!$dobTs || $dobTs >= time()) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid date of birth.']);
        exit();
    }
    $age = (int)((time() - $dobTs) / (365.25 * 24 * 3600));
    if ($age > 150) {
        echo json_encode(['status' => 'error', 'message' => 'Date of birth not realistic.']);
        exit();
    }
}

$validBlood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', ''];
if (!in_array($bloodGroup, $validBlood)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid blood group.']);
    exit();
}

if ($phone) {
    $phone = preg_replace('/\s+/', '', $phone);
    if (!preg_match('/^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$/', $phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid phone number. Use Ethiopian format e.g. 0912345678.']);
        exit();
    }
}

$tempPass = substr(str_shuffle('ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'), 0, 8);

try {
    $conn->prepare("INSERT INTO patients (name, dob, gender, phone, address, blood_group, emergency_contact, allergies, is_walkin, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')")
         ->execute([$name, $dob ?: null, $gender, $phone ?: null, $address ?: null, $bloodGroup ?: null, $emergencyContact ?: null, $allergies ?: null, $isWalkin]);

    $pid = (int)$conn->lastInsertId();
    $uname = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $name)[0])) . $pid;
    $hash = password_hash($tempPass, PASSWORD_DEFAULT);

    // Create portal account in the unified users table (role = 'patient') if not already there
    $dup = $conn->prepare("SELECT id FROM users WHERE patient_id = ? AND role = 'patient'");
    $dup->execute([$pid]);
    if (!$dup->fetch()) {
        $conn->prepare(
            "INSERT INTO users (patient_id, email, username, password, full_name, role, is_active)
             VALUES (?, ?, ?, ?, ?, 'patient', 1)"
        )->execute([$pid, $uname . '@carestream.local', $uname, $hash, $name]);
    }

    auditLog($conn, 'patients.add', "patient #$pid '$name'");

    echo json_encode([
        'status' => 'success',
        'patient_id' => $pid,
        'username' => $uname,
        'temp_password' => $tempPass,
        'message' => "Patient registered. ID: #$pid"
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Could not register patient. Try again.']);
}
