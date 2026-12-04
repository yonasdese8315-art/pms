<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Admin only
enforcePermission('staff.view');

try {
    // Patient portal accounts now live in the unified users table (role = 'patient')
    $stmt = $conn->query(
        "SELECT u.id, u.patient_id, u.username, u.email, u.is_active, u.created_at,
                p.name AS patient_name
         FROM users u
         JOIN patients p ON p.id = u.patient_id
         WHERE u.role = 'patient'
         ORDER BY u.created_at DESC"
    );
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
