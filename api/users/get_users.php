<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('staff.view');

try {
    $stmt = $conn->query(
        "SELECT id, username, full_name, role, is_active, created_at
         FROM users
         ORDER BY role, full_name ASC"
    );
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
