<?php
/**
 * Patient self-requests an appointment.
 * Creates appointment with status = 'pending' and requested_by = 'patient'.
 * Receptionist must confirm it before it becomes 'scheduled'.
 */
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']); exit();
}

$patient_id    = (int)$_SESSION['patient_id'];
$preferred_dt  = trim($_POST['preferred_date'] ?? '');
$reason        = trim($_POST['reason'] ?? '');

if (empty($preferred_dt)) {
    echo json_encode(['status' => 'error', 'message' => 'Preferred date and time are required.']); exit();
}
if (empty($reason)) {
    echo json_encode(['status' => 'error', 'message' => 'Please describe the reason for your visit.']); exit();
}

// Must be today or future, max 1 year ahead
$ts    = strtotime($preferred_dt);
$maxTs = strtotime('+1 year');
if ($ts === false || $ts < strtotime('today')) {
    echo json_encode(['status' => 'error', 'message' => 'Preferred date cannot be in the past.']); exit();
}
if ($ts > $maxTs) {
    echo json_encode(['status' => 'error', 'message' => 'Preferred date cannot be more than 1 year from today.']); exit();
}

try {
    // Check patient has no other pending request (prevent spamming)
    $dup = $conn->prepare(
        "SELECT id FROM appointments WHERE patient_id = ? AND status = 'pending' AND requested_by = 'patient'"
    );
    $dup->execute([$patient_id]);
    if ($dup->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'You already have a pending appointment request. Please wait for reception to confirm it, or cancel it first.']);
        exit();
    }

    $conn->prepare(
        "INSERT INTO appointments (patient_id, appointment_date, reason, status, requested_by)
         VALUES (?, ?, ?, 'pending', 'patient')"
    )->execute([$patient_id, $preferred_dt, $reason]);

    echo json_encode(['status' => 'success', 'message' => 'Your appointment request has been submitted. Reception will confirm it shortly.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
}
