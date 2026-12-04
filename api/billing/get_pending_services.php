<?php
/**
 * GET /api/billing/get_pending_services.php
 * ─────────────────────────────────────────
 * Returns pending prescriptions and lab tests that have NOT yet been billed.
 * Used by the receptionist billing page to know what to invoice.
 *
 * Only receptionist and admin can call this.
 */
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('billing.create');

try {
    // ── Pending prescriptions with no paid or pending bill linked ──────────
    $rx_sql = "
        SELECT
            p.id            AS prescription_id,
            p.created_at,
            p.notes,
            pt.id           AS patient_id,
            pt.name         AS patient_name,
            u.full_name     AS doctor_name,
            -- check if a billing row already exists for this prescription
            (SELECT COUNT(*) FROM billing b
             WHERE b.ref_id = p.id
               AND b.billing_type = 'prescription'
               AND b.status IN ('pending','paid')) AS already_billed,
            -- get the pending bill id if it exists (so receptionist can mark paid inline)
            (SELECT b.id FROM billing b
             WHERE b.ref_id = p.id
               AND b.billing_type = 'prescription'
               AND b.status = 'pending'
             LIMIT 1) AS pending_bill_id,
            -- collect medicine names for display
            GROUP_CONCAT(pi.medicine_name ORDER BY pi.id SEPARATOR ', ') AS medicines
        FROM prescriptions p
        JOIN patients pt ON p.patient_id = pt.id
        LEFT JOIN users u ON p.doctor_id = u.id
        LEFT JOIN prescription_items pi ON pi.prescription_id = p.id
        WHERE p.status = 'pending'
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ";
    $rx_stmt = $conn->query($rx_sql);
    $prescriptions = $rx_stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Pending lab tests with no paid or pending bill linked ──────────────
    $lab_sql = "
        SELECT
            lt.id           AS lab_test_id,
            lt.test_name,
            lt.notes,
            lt.requested_at,
            lt.status       AS test_status,
            pt.id           AS patient_id,
            pt.name         AS patient_name,
            u.full_name     AS doctor_name,
            -- check if a billing row already exists for this lab test
            (SELECT COUNT(*) FROM billing b
             WHERE b.ref_id = lt.id
               AND b.billing_type = 'lab_test'
               AND b.status IN ('pending','paid')) AS already_billed,
            -- get the pending bill id if it exists
            (SELECT b.id FROM billing b
             WHERE b.ref_id = lt.id
               AND b.billing_type = 'lab_test'
               AND b.status = 'pending'
             LIMIT 1) AS pending_bill_id
        FROM lab_tests lt
        JOIN patients pt ON lt.patient_id = pt.id
        LEFT JOIN users u ON lt.doctor_id = u.id
        WHERE lt.status = 'requested'
        ORDER BY lt.requested_at DESC
    ";
    $lab_stmt = $conn->query($lab_sql);
    $lab_tests = $lab_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status'        => 'success',
        'prescriptions' => $prescriptions,
        'lab_tests'     => $lab_tests,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
