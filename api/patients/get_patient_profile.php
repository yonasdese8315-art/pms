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
    // Join patients (clinical data) with users (portal credentials) via users.patient_id
    $stmt = $conn->prepare(
        "SELECT p.id, p.name, p.dob, p.gender, p.phone, p.address, p.blood_group, p.status,
                u.email, u.username
         FROM patients p
         LEFT JOIN users u ON u.patient_id = p.id AND u.role = 'patient'
         WHERE p.id = ?"
    );
    $stmt->execute([$patient_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        echo json_encode(['status' => 'error', 'message' => 'Patient record not found.']);
        exit();
    }

    echo json_encode(['status' => 'success', 'data' => $profile]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
