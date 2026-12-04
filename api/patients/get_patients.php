<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

try {
    $limit  = isset($_GET['limit'])  ? (int)$_GET['limit']  : 0;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $search = trim($_GET['search']   ?? '');

    $params = [];
    $where  = '';
    if (!empty($search)) {
        $where    = " WHERE (name LIKE ? OR phone LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    $sql = "SELECT id, name, dob, gender, phone, blood_group, is_walkin, status,
                   emergency_contact, allergies
            FROM patients" . $where . " ORDER BY id DESC";

    if ($limit > 0) {
        $sql     .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    error_log('Get patients error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Could not load patients."]);
}
