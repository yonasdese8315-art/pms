<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

// Patient sees ONLY their own billing — hard-coded to session patient_id
$patient_id = (int)$_SESSION['patient_id'];

try {
    $stmt = $conn->prepare(
        "SELECT id, amount, description, status, paid_at, created_at
         FROM billing
         WHERE patient_id = ?
         ORDER BY created_at DESC"
    );
    $stmt->execute([$patient_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
