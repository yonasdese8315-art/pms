<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('emergency.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST only."]);
    exit();
}

$patientId = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$triage = trim($_POST['triage_level'] ?? '');
$roomId = isset($_POST['room_id']) ? (int)$_POST['room_id'] : null;

$walkinName = trim($_POST['walkin_name'] ?? 'Unknown Walk-in');
$walkinGender = trim($_POST['walkin_gender'] ?? 'Male');
$walkinPhone = trim($_POST['walkin_phone'] ?? '');

if (!in_array($triage, ['Red', 'Yellow', 'Green'])) {
    echo json_encode(["status" => "error", "message" => "Triage must be Red, Yellow or Green."]);
    exit();
}

if (!$walkinName) $walkinName = 'Unknown Walk-in';
if (strlen($walkinName) > 100) $walkinName = substr($walkinName, 0, 100);

try {
    $conn->beginTransaction();

    if ($patientId <= 0) {
        $conn->prepare("INSERT INTO patients (name, gender, phone, status, is_walkin) VALUES (?, ?, ?, 'admitted', 1)")
             ->execute([$walkinName, $walkinGender, $walkinPhone ?: null]);
        $patientId = (int)$conn->lastInsertId();
    }

    $conn->prepare("INSERT INTO emergency_cases (patient_id, triage_level, status) VALUES (?, ?, 'active')")
         ->execute([$patientId, $triage]);

    $conn->prepare("UPDATE patients SET status='admitted', room_id=? WHERE id=?")
         ->execute([$roomId ?: null, $patientId]);

    if ($roomId) {
        $conn->prepare("UPDATE rooms SET occupied=occupied+1 WHERE id=?")
             ->execute([$roomId]);
    }

    $conn->commit();
    auditLog($conn, 'emergency.add', "patient #$patientId triage:$triage");

    echo json_encode(["status" => "success", "message" => "Emergency registered.", "patient_id" => $patientId]);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(["status" => "error", "message" => "Could not register. Try again."]);
}
