<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([]); exit();
}

$p_id = (int)$_GET['id'];

try {
    $sql = "SELECT mr.*, u.full_name AS doctor_name
            FROM medical_records mr
            LEFT JOIN users u ON mr.doctor_id = u.id
            WHERE mr.patient_id = ?
            ORDER BY mr.visit_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$p_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
