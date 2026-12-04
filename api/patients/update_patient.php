<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only admin can edit patient demographic info
// Doctors write medical records (records.add/update), not patient profile data
// Patients update their own profile via update_patient_profile.php
enforcePermission('staff.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'POST required.']);
    exit();
}

$id          = isset($_POST['id'])          ? (int)$_POST['id']          : 0;
$name        = trim($_POST['name']          ?? '');
$dob         = trim($_POST['dob']           ?? '');
$gender      = trim($_POST['gender']        ?? 'Male');
$phone       = trim($_POST['phone']         ?? '');
$address     = trim($_POST['address']       ?? '');
$blood_group = trim($_POST['blood_group']   ?? '');

if ($id <= 0 || empty($name)) {
    echo json_encode(['success' => false, 'error' => 'Patient ID and name are required.']);
    exit();
}

$allowed_genders = ['Male', 'Female'];
if (!in_array($gender, $allowed_genders)) $gender = 'Male';

try {
    $check = $conn->prepare("SELECT id FROM patients WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Patient not found.']);
        exit();
    }

    $conn->prepare(
        "UPDATE patients SET name=?, dob=?, gender=?, phone=?, address=?, blood_group=? WHERE id=?"
    )->execute([$name, $dob ?: null, $gender, $phone, $address, $blood_group, $id]);

    auditLog($conn, 'patients.update', "patient #{$id} '{$name}'");

    echo json_encode(['success' => true, 'message' => 'Patient updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
