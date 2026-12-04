<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('staff.view');

try {
    $stmt = $conn->query(
        "SELECT username, role, action, target, ip_address, created_at
         FROM audit_log
         ORDER BY created_at DESC
         LIMIT 10"
    );
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
