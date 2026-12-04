<?php
header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../config/auth.php';

enforcePermission('appointments.confirm');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST only.']);
    exit();
}

$apptId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$doctorId = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
$finalDate = trim($_POST['final_date'] ?? '');

if (!$apptId || !$doctorId || !$finalDate) {
    echo json_encode(['status' => 'error', 'message' => 'Appointment, doctor and date are all required.']);
    exit();
}

$ts = strtotime($finalDate);
if (!$ts || $ts < strtotime('today')) {
    echo json_encode(['status' => 'error', 'message' => 'Date cannot be in the past.']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT id, status FROM appointments WHERE id = ?");
    $stmt->execute([$apptId]);
    $appt = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appt) {
        echo json_encode(['status' => 'error', 'message' => 'Appointment not found.']);
        exit();
    }
    if ($appt['status'] !== 'pending') {
        echo json_encode(['status' => 'error', 'message' => 'Only pending appointments can be confirmed.']);
        exit();
    }

    $doc = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'doctor' AND is_active = 1");
    $doc->execute([$doctorId]);
    if (!$doc->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Doctor not found or inactive.']);
        exit();
    }

    $conn->prepare("UPDATE appointments SET status='scheduled', doctor_id=?, appointment_date=?, confirmed_by=?, confirmed_at=NOW() WHERE id=?")
         ->execute([$doctorId, $finalDate, $_SESSION['user_id'], $apptId]);

    auditLog($conn, 'appointments.confirmed', "appointment #$apptId");

    echo json_encode(['status' => 'success', 'message' => 'Appointment confirmed.']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong.']);
}
