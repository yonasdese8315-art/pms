<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('emergency.view');

$sql = "SELECT e.*,
               p.name       AS patient_name,
               p.phone      AS patient_phone,
               p.is_walkin,
               r.room_number,
               -- Only count bills created AFTER this emergency case was registered
               -- Prevents old paid bills (consultations etc.) from unlocking discharge
               (SELECT COUNT(*) FROM billing b
                WHERE b.patient_id = e.patient_id
                  AND b.status = 'paid'
                  AND b.created_at >= e.arrival_time) AS emergency_bill_paid,
               -- Bill exists (any type) created after this emergency
               (SELECT COUNT(*) FROM billing b
                WHERE b.patient_id = e.patient_id
                  AND b.created_at >= e.arrival_time) AS emergency_bill_exists
        FROM emergency_cases e
        JOIN patients p ON e.patient_id = p.id
        LEFT JOIN rooms r ON p.room_id = r.id
        WHERE e.status = 'active'
        ORDER BY CASE
            WHEN e.triage_level = 'Red'    THEN 1
            WHEN e.triage_level = 'Yellow' THEN 2
            ELSE 3 END ASC,
            e.arrival_time ASC";

try {
    $stmt  = $conn->query($sql);
    $cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cases as &$c) {
        $c['emergency_bill_paid']   = (int)$c['emergency_bill_paid']   > 0;
        $c['emergency_bill_exists'] = (int)$c['emergency_bill_exists'] > 0;
        $c['is_walkin']             = (int)$c['is_walkin']             > 0;
        // bill_paid kept for backward compat with dashboard
        $c['bill_paid'] = $c['emergency_bill_paid'];
    }
    echo json_encode($cases);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
