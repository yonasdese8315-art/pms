<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only doctors can request lab tests
enforcePermission('lab.request');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$test_name  = trim($_POST['test_name'] ?? '');
$notes      = trim($_POST['notes']     ?? '');
$doctor_id  = (int)$_SESSION['user_id'];

if ($patient_id <= 0 || $test_name === '') {
    echo json_encode(['status' => 'error', 'message' => 'Patient and test name are required.']);
    exit();
}

try {
    $stmt = $conn->prepare(
        "INSERT INTO lab_tests (patient_id, doctor_id, test_name, notes, status)
         VALUES (?, ?, ?, ?, 'requested')"
    );
    $stmt->execute([$patient_id, $doctor_id, $test_name, $notes]);
    $id = $conn->lastInsertId();

    auditLog($conn, 'lab.request', "lab_test #{$id} for patient #{$patient_id}");

    echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'Lab test requested.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
