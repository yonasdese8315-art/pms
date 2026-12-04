<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('billing.create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST only.']);
    exit();
}

$patientId = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
$desc = trim($_POST['description'] ?? '');
$type = trim($_POST['billing_type'] ?? 'other');
$refId = isset($_POST['ref_id']) ? (int)$_POST['ref_id'] : null;

$validTypes = ['consultation', 'prescription', 'lab_test', 'room', 'emergency', 'other'];
if (!in_array($type, $validTypes)) $type = 'other';

if ($patientId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Please select a patient.']);
    exit();
}
if ($amount <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Amount must be greater than zero.']);
    exit();
}
if ($amount > 1000000) {
    echo json_encode(['status' => 'error', 'message' => 'Amount too large.']);
    exit();
}

try {
    $check = $conn->prepare("SELECT id FROM patients WHERE id = ?");
    $check->execute([$patientId]);
    if (!$check->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Patient not found.']);
        exit();
    }

    // don't allow duplicate bills for same prescription or lab test
    if ($refId && in_array($type, ['prescription', 'lab_test'])) {
        $dup = $conn->prepare("SELECT id FROM billing WHERE ref_id = ? AND billing_type = ? AND status IN ('pending','paid')");
        $dup->execute([$refId, $type]);
        if ($dup->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'A bill for this ' . $type . ' already exists.']);
            exit();
        }
    }

    $conn->prepare("INSERT INTO billing (patient_id, amount, description, billing_type, ref_id, status) VALUES (?, ?, ?, ?, ?, 'pending')")
         ->execute([$patientId, $amount, $desc, $type, $refId ?: null]);

    $newId = $conn->lastInsertId();
    auditLog($conn, 'billing.create', "invoice #$newId for patient #$patientId ($type)");

    echo json_encode(['status' => 'success', 'message' => 'Invoice created.', 'id' => $newId]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Could not create invoice. Try again.']);
}
