<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Patients see only their own — admin sees all
if (isset($_SESSION['patient_id'])) {
    // Patient portal session
    $patient_id = (int)$_SESSION['patient_id'];
    try {
        $stmt = $conn->prepare(
            "SELECT id, subject, message, status, admin_reply, replied_at, created_at
             FROM complaints WHERE patient_id = ? ORDER BY created_at DESC"
        );
        $stmt->execute([$patient_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}

// Staff session — admin only
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Admin access required.']);
    exit();
}

try {
    $stmt = $conn->query(
        "SELECT c.*, p.name AS patient_name
         FROM complaints c
         JOIN patients p ON c.patient_id = p.id
         ORDER BY c.created_at DESC"
    );
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
