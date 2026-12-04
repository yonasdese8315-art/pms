<?php
ob_start();
require_once '../../config/db.php';
ob_end_clean();
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

// Patient views their own prescriptions only
if (!isset($_SESSION['patient_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated as patient.']);
    exit();
}

$patient_id = (int)$_SESSION['patient_id'];

try {
    $sql = "SELECT p.id, p.notes, p.status, p.created_at, p.dispensed_at,
                   u.full_name AS doctor_name
            FROM prescriptions p
            LEFT JOIN users u ON p.doctor_id = u.id
            WHERE p.patient_id = ?
            ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$patient_id]);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $item_stmt = $conn->prepare(
        "SELECT medicine_name, dosage, frequency, duration, quantity
         FROM prescription_items WHERE prescription_id = ?"
    );
    foreach ($prescriptions as &$rx) {
        $item_stmt->execute([$rx['id']]);
        $rx['items'] = $item_stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode($prescriptions);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
