<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

try {
    // Optional patient_id filter — used by admin complaint history view
    $patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

    if ($patient_id > 0) {
        $sql  = "SELECT a.id, a.patient_id, a.doctor_id, a.appointment_date,
                        a.reason, a.status, a.notes,
                        a.requested_by, a.cancel_reason, a.extend_reason,
                        p.name AS patient_name,
                        u.full_name AS doctor_name
                 FROM appointments a
                 LEFT JOIN patients p ON a.patient_id = p.id
                 LEFT JOIN users    u ON a.doctor_id  = u.id
                 WHERE a.patient_id = ?
                 ORDER BY a.appointment_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$patient_id]);
    } else {
        $sql  = "SELECT a.id, a.patient_id, a.doctor_id, a.appointment_date,
                        a.reason, a.status, a.notes,
                        a.requested_by, a.cancel_reason, a.extend_reason,
                        p.name AS patient_name,
                        u.full_name AS doctor_name
                 FROM appointments a
                 LEFT JOIN patients p ON a.patient_id = p.id
                 LEFT JOIN users    u ON a.doctor_id  = u.id
                 ORDER BY a.appointment_date ASC";
        $stmt = $conn->query($sql);
    }
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
