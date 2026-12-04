<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// All roles that can view prescriptions
enforcePermission('prescriptions.view');

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$status     = trim($_GET['status'] ?? '');

try {
    $where = []; $params = [];
    if ($patient_id > 0) { $where[] = "p.patient_id = ?"; $params[] = $patient_id; }
    if (!empty($status))  { $where[] = "p.status = ?";     $params[] = $status; }

    $sql = "SELECT p.*,
                   pt.name      AS patient_name,
                   u.full_name  AS doctor_name,
                   u.username   AS doctor_username,
                   d.full_name  AS dispensed_by_name,
                   -- Is there a paid bill specifically linked to this prescription?
                   (SELECT COUNT(*) FROM billing b
                    WHERE b.ref_id = p.id
                      AND b.billing_type = 'prescription'
                      AND b.status = 'paid') AS bill_paid,
                   -- Is there any bill (paid or pending) linked to this prescription?
                   (SELECT COUNT(*) FROM billing b
                    WHERE b.ref_id = p.id
                      AND b.billing_type = 'prescription'
                      AND b.status IN ('pending','paid')) AS bill_exists
            FROM prescriptions p
            LEFT JOIN patients pt ON p.patient_id  = pt.id
            LEFT JOIN users    u  ON p.doctor_id   = u.id
            LEFT JOIN users    d  ON p.dispensed_by = d.id"
         . (!empty($where) ? " WHERE " . implode(" AND ", $where) : "")
         . " ORDER BY p.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $item_stmt = $conn->prepare("SELECT * FROM prescription_items WHERE prescription_id = ?");
    foreach ($prescriptions as &$rx) {
        $item_stmt->execute([$rx['id']]);
        $rx['items']      = $item_stmt->fetchAll(PDO::FETCH_ASSOC);
        // Cast to bool for easy JS use
        $rx['bill_paid']   = (int)$rx['bill_paid']   > 0;
        $rx['bill_exists'] = (int)$rx['bill_exists'] > 0;
    }
    unset($rx);

    echo json_encode($prescriptions);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
