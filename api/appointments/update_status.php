<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Doctor confirms/completes appointments; receptionist can cancel
enforcePermission('appointments.view');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'POST required.']);
    exit();
}

$id        = isset($_POST['id'])     ? (int)$_POST['id']   : 0;
$status    = trim($_POST['status']   ?? '');
$doctor_id = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : null;

$allowed = ['pending', 'scheduled', 'confirmed', 'completed', 'cancelled'];

if ($id <= 0 || !in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'Invalid appointment ID or status.']);
    exit();
}

// Role restrictions
$role = $_SESSION['role'];
// Receptionist: can cancel or set pending; cannot complete
if ($role === 'receptionist' && !in_array($status, ['pending', 'cancelled'])) {
    echo json_encode(['success' => false, 'error' => 'Receptionist can only cancel appointments.']);
    exit();
}
// Doctor: can complete or cancel their own scheduled appointments
if ($role === 'doctor' && !in_array($status, ['completed', 'cancelled'])) {
    echo json_encode(['success' => false, 'error' => 'Doctors can only complete or cancel appointments.']);
    exit();
}

try {
    // Assign doctor if provided (doctor confirming their own appointment)
    if ($doctor_id && $doctor_id > 0) {
        $conn->prepare("UPDATE appointments SET status=?, doctor_id=? WHERE id=?")
             ->execute([$status, $doctor_id, $id]);
    } else {
        $conn->prepare("UPDATE appointments SET status=? WHERE id=?")
             ->execute([$status, $id]);
    }

    auditLog($conn, "appointments.{$status}", "appointment #{$id}");

    echo json_encode(['success' => true, 'message' => "Appointment marked as '{$status}'."]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
