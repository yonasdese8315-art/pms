<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only doctors can update medical records
enforcePermission('records.update');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$record_id      = isset($_POST['record_id'])         ? (int)$_POST['record_id']          : 0;
$diagnosis      = trim($_POST['diagnosis']           ?? '');
$treatment_plan = trim($_POST['treatment_plan']      ?? '');
$meds           = trim($_POST['prescribed_medicine'] ?? '');
$notes          = trim($_POST['notes']               ?? '');
$doctor_id      = (int)$_SESSION['user_id'];

if ($record_id <= 0 || empty($diagnosis)) {
    echo json_encode(['status' => 'error', 'message' => 'Record ID and diagnosis are required.']);
    exit();
}

try {
    // Verify the record exists and belongs to this doctor
    $check = $conn->prepare("SELECT id, doctor_id FROM medical_records WHERE id = ?");
    $check->execute([$record_id]);
    $record = $check->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        echo json_encode(['status' => 'error', 'message' => 'Record not found.']);
        exit();
    }

    // Only the doctor who wrote the record (or admin) can update it
    if ((int)$record['doctor_id'] !== $doctor_id && $_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'You can only edit records you wrote.']);
        exit();
    }

    $conn->prepare(
        "UPDATE medical_records
         SET diagnosis = ?, treatment_plan = ?, prescribed_medicine = ?, notes = ?
         WHERE id = ?"
    )->execute([$diagnosis, $treatment_plan, $meds, $notes, $record_id]);

    auditLog($conn, 'records.update', "medical_record #{$record_id}");

    echo json_encode(['status' => 'success', 'message' => 'Record updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
