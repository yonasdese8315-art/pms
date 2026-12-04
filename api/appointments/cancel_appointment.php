<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$is_patient = isset($_SESSION['patient_id']);
$is_staff = isset($_SESSION['user_id']);

if (!$is_patient && !$is_staff) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not logged in.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST only.']);
    exit();
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$reason = trim($_POST['cancel_reason'] ?? '');

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID.']);
    exit();
}
if (!$reason) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a reason for cancellation.']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
    $appt = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appt) {
        echo json_encode(['status' => 'error', 'message' => 'Appointment not found.']);
        exit();
    }
    if ($appt['status'] === 'completed') {
        echo json_encode(['status' => 'error', 'message' => 'Cannot cancel a completed appointment.']);
        exit();
    }
    if ($appt['status'] === 'cancelled') {
        echo json_encode(['status' => 'error', 'message' => 'Already cancelled.']);
        exit();
    }

    $role = $_SESSION['role'] ?? '';
    $bookedBy = $appt['requested_by'] ?? 'receptionist';
    $apptTime = strtotime($appt['appointment_date']);
    $tooClose = time() >= ($apptTime - 6 * 3600);

    // Patient: can only cancel appointments they requested
    if ($is_patient) {
        if ((int)$appt['patient_id'] !== (int)$_SESSION['patient_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Not your appointment.']);
            exit();
        }
        if ($bookedBy !== 'patient') {
            echo json_encode(['status' => 'error', 'message' => 'You can only cancel appointments you requested yourself.']);
            exit();
        }
        if ($tooClose) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot cancel within 6 hours of appointment.']);
            exit();
        }
    }

    // Doctor: can only cancel appointments they scheduled themselves
    if ($is_staff && $role === 'doctor') {
        $isAssigned = (int)$appt['doctor_id'] === (int)$_SESSION['user_id'];
        if (!$isAssigned) {
            echo json_encode(['status' => 'error', 'message' => 'You can only cancel appointments assigned to you.']);
            exit();
        }
        if ($bookedBy !== 'doctor') {
            echo json_encode(['status' => 'error', 'message' => 'You can only cancel appointments you scheduled yourself. Patient and receptionist appointments are managed by them.']);
            exit();
        }
        if ($appt['status'] === 'pending') {
            echo json_encode(['status' => 'error', 'message' => 'Pending patient requests go through reception.']);
            exit();
        }
        if ($tooClose) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot cancel within 6 hours of appointment.']);
            exit();
        }
    }

    // Receptionist: can only cancel appointments they booked
    if ($is_staff && $role === 'receptionist') {
        if ($bookedBy !== 'receptionist') {
            echo json_encode(['status' => 'error', 'message' => 'You can only cancel appointments you booked. Patient and doctor appointments are managed by them.']);
            exit();
        }
    }

    $conn->prepare("UPDATE appointments SET status='cancelled', cancel_reason=? WHERE id=?")
         ->execute([$reason, $id]);

    echo json_encode(['status' => 'success', 'message' => 'Appointment cancelled.']);

} catch (PDOException $e) {
    error_log('cancel_appointment error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong, try again.']);
}
