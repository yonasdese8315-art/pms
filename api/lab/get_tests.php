<?php
ob_start(); // catch any accidental output before headers
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean(); // discard any whitespace/warnings
header('Content-Type: application/json');

enforcePermission('lab.view');

$role       = $_SESSION['role'];
$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$status     = $_GET['status'] ?? '';

// Patients can only see their own tests.
// The patient_id is stored directly on the users row (users.patient_id).
if ($role === 'patient') {
    $mapStmt = $conn->prepare("SELECT patient_id FROM users WHERE id = ? AND role = 'patient'");
    $mapStmt->execute([$_SESSION['user_id']]);
    $map = $mapStmt->fetch(PDO::FETCH_ASSOC);
    if (!$map) { echo json_encode([]); exit(); }
    $patient_id = (int)$map['patient_id'];
}

$sql = "SELECT lt.*,
               p.name       AS patient_name,
               u.full_name  AS doctor_name,
               (SELECT COUNT(*) FROM billing b
                WHERE b.ref_id = lt.id
                  AND b.billing_type = 'lab_test'
                  AND b.status = 'paid') AS payment_paid,
               (SELECT COUNT(*) FROM prescriptions pr
                WHERE (pr.record_id = lt.id
                   OR (pr.patient_id = lt.patient_id
                       AND pr.created_at >= lt.requested_at))
                AND pr.status IN ('pending','dispensed')
               ) AS prescription_written
        FROM lab_tests lt
        JOIN patients p  ON lt.patient_id = p.id
        LEFT JOIN users u ON lt.doctor_id  = u.id
        WHERE 1=1";

$params = [];

if ($patient_id > 0) {
    $sql     .= " AND lt.patient_id = ?";
    $params[] = $patient_id;
}
if ($status !== '') {
    $sql     .= " AND lt.status = ?";
    $params[] = $status;
}
// Doctors only see their own lab requests
if ($role === 'doctor') {
    $sql     .= " AND lt.doctor_id = ?";
    $params[] = (int)$_SESSION['user_id'];
}

$sql .= " ORDER BY lt.requested_at DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['payment_paid']         = (int)$row['payment_paid'] > 0;
        $row['prescription_written'] = (int)$row['prescription_written'] > 0;
    }

    echo json_encode($rows);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
