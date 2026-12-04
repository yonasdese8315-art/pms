<?php
require_once '../../config/db.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST only"]);
    exit();
}

$patientId = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$date = trim($_POST['appointment_date'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if ($patientId <= 0 || !$date) {
    echo json_encode(["status" => "error", "message" => "Patient and date are required."]);
    exit();
}

$dateTs = strtotime($date);
if (!$dateTs) {
    echo json_encode(["status" => "error", "message" => "Invalid date."]);
    exit();
}
if ($dateTs < strtotime('today')) {
    echo json_encode(["status" => "error", "message" => "Date cannot be in the past."]);
    exit();
}
if ($dateTs > strtotime('+1 year')) {
    echo json_encode(["status" => "error", "message" => "Date too far ahead."]);
    exit();
}

try {
    $check = $conn->prepare("SELECT id FROM patients WHERE id = ?");
    $check->execute([$patientId]);
    if ($check->rowCount() === 0) {
        echo json_encode(["status" => "error", "message" => "Patient not found."]);
        exit();
    }

    $role = $_SESSION['role'] ?? 'receptionist';
    $bookedBy = $role === 'doctor' ? 'doctor' : 'receptionist';

    if ($role === 'doctor') {
        $doctorId = (int)$_SESSION['user_id'];
    } else {
        $doctorId = isset($_POST['doctor_id']) && (int)$_POST['doctor_id'] > 0
            ? (int)$_POST['doctor_id'] : null;
    }

    if ($doctorId) {
        $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status, requested_by) VALUES (?, ?, ?, ?, 'scheduled', ?)")
             ->execute([$patientId, $doctorId, $date, $reason, $bookedBy]);
    } else {
        $conn->prepare("INSERT INTO appointments (patient_id, appointment_date, reason, status, requested_by) VALUES (?, ?, ?, 'scheduled', ?)")
             ->execute([$patientId, $date, $reason, $bookedBy]);
    }

    echo json_encode(["status" => "success"]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
