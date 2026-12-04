<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// ONLY doctors can write prescriptions
enforcePermission('prescriptions.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status"=>"error","message"=>"Method not allowed"]); exit();
}

$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$doctor_id  = $_SESSION['user_id'];
$notes      = trim($_POST['notes'] ?? '');
$medicines  = $_POST['medicines'] ?? [];
$lab_test_id = isset($_POST['lab_test_id']) ? (int)$_POST['lab_test_id'] : null;

if ($patient_id <= 0 || empty($medicines)) {
    echo json_encode(["status"=>"error","message"=>"Patient and at least one medicine are required."]); exit();
}

try {
    $conn->beginTransaction();

    $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, record_id, notes, status) VALUES (?, ?, ?, ?, 'pending')")
         ->execute([$patient_id, $doctor_id, $lab_test_id ?: null, $notes]);
    $rx_id = $conn->lastInsertId();

    $item_stmt = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration, quantity) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($medicines as $med) {
        $name     = trim($med['name']      ?? '');
        $dosage   = trim($med['dosage']    ?? '');
        $freq     = trim($med['frequency'] ?? '');
        $duration = trim($med['duration']  ?? '');
        $qty      = isset($med['quantity']) ? (int)$med['quantity'] : 1;
        if ($qty <= 0) $qty = 1;  // quantity must be at least 1
        if (!empty($name)) {
            $item_stmt->execute([$rx_id, $name, $dosage, $freq, $duration, $qty]);
        }
    }

    $conn->commit();
    auditLog($conn, 'prescriptions.add', "prescription #{$rx_id} patient #{$patient_id}");
    echo json_encode(["status"=>"success", "id"=>$rx_id]);
} catch (Exception $e) {
    $conn->rollBack();
    error_log('Add prescription error: ' . $e->getMessage());
    echo json_encode(["status"=>"error","message"=>"Could not save prescription. Please try again."]);
}
?>
