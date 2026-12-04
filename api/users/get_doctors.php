<?php
/**
 * Returns active doctors — used by receptionist when confirming appointments.
 * Requires appointments.confirm permission (receptionist has this).
 */
header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../config/auth.php';

enforcePermission('appointments.confirm');

try {
    $stmt = $conn->prepare(
        "SELECT id, full_name FROM users
         WHERE role = 'doctor' AND is_active = 1
         ORDER BY full_name ASC"
    );
    $stmt->execute();
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'doctors' => $doctors]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
