<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('records.view');

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$limit      = isset($_GET['limit'])      ? (int)$_GET['limit']      : 0;

try {
    if ($patient_id > 0) {
        $sql  = "SELECT mr.*, p.name AS patient_name, u.full_name AS doctor_name
                 FROM medical_records mr
                 LEFT JOIN patients p ON mr.patient_id = p.id
                 LEFT JOIN users    u ON mr.doctor_id  = u.id
                 WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$patient_id]);
    } else {
        $sql  = "SELECT mr.*, p.name AS patient_name, u.full_name AS doctor_name
                 FROM medical_records mr
                 LEFT JOIN patients p ON mr.patient_id = p.id
                 LEFT JOIN users    u ON mr.doctor_id  = u.id
                 ORDER BY mr.visit_date DESC";
        if ($limit > 0) $sql .= " LIMIT $limit";
        $stmt = $conn->query($sql);
    }
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
