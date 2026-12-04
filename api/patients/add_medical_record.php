<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// ONLY doctors can write medical records
enforcePermission('records.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$p_id           = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$doctor_id      = $_SESSION['user_id'];
$diagnosis      = trim($_POST['diagnosis']           ?? '');
$treatment_plan = trim($_POST['treatment_plan']      ?? '');
$meds           = trim($_POST['prescribed_medicine'] ?? '');
$notes          = trim($_POST['notes']               ?? '');

if ($p_id <= 0 || empty($diagnosis)) {
    echo json_encode(['status' => 'error', 'message' => 'Patient ID and diagnosis are required.']);
    exit();
}

try {
    $conn->prepare(
        "INSERT INTO medical_records
             (patient_id, doctor_id, diagnosis, treatment_plan, prescribed_medicine, notes, visit_date)
         VALUES (?, ?, ?, ?, ?, ?, NOW())"
    )->execute([$p_id, $doctor_id, $diagnosis, $treatment_plan, $meds, $notes]);

    $record_id = (int)$conn->lastInsertId();

    auditLog($conn, 'records.add', "medical_record #{$record_id} patient #{$p_id}");

    echo json_encode([
        'status'    => 'success',
        'message'   => 'Medical record saved successfully.',
        'record_id' => $record_id
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

