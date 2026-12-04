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
$newDate = trim($_POST['new_date'] ?? '');
$reason = trim($_POST['extend_reason'] ?? '');

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID.']);
    exit();
}
if (!$newDate) {
    echo json_encode(['status' => 'error', 'message' => 'New date is required.']);
    exit();
}
if (!$reason) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a reason.']);
    exit();
}

$ts = strtotime($newDate);
if (!$ts || $ts < strtotime('today')) {
    echo json_encode(['status' => 'error', 'message' => 'Date cannot be in the past.']);
    exit();
}
if ($ts > strtotime('+1 year')) {
    echo json_encode(['status' => 'error', 'message' => 'Date too far ahead.']);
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
    if (in_array($appt['status'], ['completed', 'cancelled'])) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot reschedule a ' . $appt['status'] . ' appointment.']);
        exit();
    }

    $role = $_SESSION['role'] ?? '';
    $bookedBy = $appt['requested_by'] ?? 'receptionist';
    $apptTime = strtotime($appt['appointment_date']);
    $tooClose = time() >= ($apptTime - 6 * 3600);

    // Patient: can only reschedule appointments they requested
    if ($is_patient) {
        if ((int)$appt['patient_id'] !== (int)$_SESSION['patient_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Not your appointment.']);
            exit();
        }
        if ($bookedBy !== 'patient') {
            echo json_encode(['status' => 'error', 'message' => 'You can only reschedule appointments you requested yourself.']);
            exit();
        }
        if ($tooClose) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot reschedule within 6 hours.']);
            exit();
        }
    }

    // Doctor: can only reschedule appointments they scheduled themselves
    if ($is_staff && $role === 'doctor') {
        $isAssigned = (int)$appt['doctor_id'] === (int)$_SESSION['user_id'];
        if (!$isAssigned) {
            echo json_encode(['status' => 'error', 'message' => 'You can only reschedule appointments assigned to you.']);
            exit();
        }
        if ($bookedBy !== 'doctor') {
            echo json_encode(['status' => 'error', 'message' => 'You can only reschedule appointments you scheduled yourself. Patient and receptionist appointments are managed by them.']);
            exit();
        }
        if ($appt['status'] === 'pending') {
            echo json_encode(['status' => 'error', 'message' => 'Pending patient requests go through reception.']);
            exit();
        }
        if ($tooClose) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot reschedule within 6 hours.']);
            exit();
        }
    }

    // Receptionist: can only reschedule appointments they booked
    if ($is_staff && $role === 'receptionist') {
        if ($bookedBy !== 'receptionist') {
            echo json_encode(['status' => 'error', 'message' => 'You can only reschedule appointments you booked. Patient and doctor appointments are managed by them.']);
            exit();
        }
    }

    $conn->prepare("UPDATE appointments SET appointment_date=?, extend_reason=? WHERE id=?")
         ->execute([$newDate, $reason, $id]);

    echo json_encode(['status' => 'success', 'message' => 'Appointment rescheduled.']);

} catch (PDOException $e) {
    error_log('extend_appointment error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong, try again.']);
}
