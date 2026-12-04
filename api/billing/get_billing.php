<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('billing.view');

try {
    // Support optional patient_id filter
    $patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
    $limit      = isset($_GET['limit'])      ? (int)$_GET['limit']      : 200;
    $offset     = isset($_GET['offset'])     ? (int)$_GET['offset']     : 0;

    $where  = $patient_id > 0 ? "WHERE b.patient_id = ?" : "";
    $params = $patient_id > 0 ? [$patient_id, $limit, $offset] : [$limit, $offset];

    $sql = "SELECT b.id, b.patient_id, b.amount, b.description, b.status,
                   b.billing_type, b.ref_id, b.paid_at, b.created_at,
                   p.name AS patient_name
            FROM billing b
            LEFT JOIN patients p ON b.patient_id = p.id
            $where
            ORDER BY b.id DESC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    error_log('Get billing error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Could not load billing records."]);
}
