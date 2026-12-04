<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id     = (int)$_SESSION['patient_id'];
$appointment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($appointment_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid appointment ID.']);
    exit();
}

try {
    // Verify this appointment belongs to this patient and is still cancellable
    $check = $conn->prepare(
        "SELECT id, status, patient_id FROM appointments WHERE id = ?"
    );
    $check->execute([$appointment_id]);
    $appt = $check->fetch(PDO::FETCH_ASSOC);

    if (!$appt) {
        echo json_encode(['status' => 'error', 'message' => 'Appointment not found.']);
        exit();
    }
    // Strict ownership — patient can only cancel their own
    if ((int)$appt['patient_id'] !== $patient_id) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'You can only cancel your own appointments.']);
        exit();
    }
    if ($appt['status'] === 'completed') {
        echo json_encode(['status' => 'error', 'message' => 'Cannot cancel a completed appointment.']);
        exit();
    }
    if ($appt['status'] === 'cancelled') {
        echo json_encode(['status' => 'error', 'message' => 'Appointment is already cancelled.']);
        exit();
    }

    $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")
         ->execute([$appointment_id]);

    echo json_encode(['status' => 'success', 'message' => 'Appointment cancelled successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
