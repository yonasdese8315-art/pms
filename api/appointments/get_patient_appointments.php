<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

$patient_id = (int)$_SESSION['patient_id'];

try {
    $stmt = $conn->prepare(
        "SELECT a.id, a.appointment_date, a.reason, a.status, a.notes,
                a.requested_by, a.cancel_reason, a.extend_reason,
                u.full_name AS doctor_name
         FROM appointments a
         LEFT JOIN users u ON a.doctor_id = u.id
         WHERE a.patient_id = ?
         ORDER BY a.appointment_date DESC"
    );
    $stmt->execute([$patient_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
