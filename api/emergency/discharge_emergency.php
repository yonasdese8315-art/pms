<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Receptionist discharges emergency patients (after bill paid)
enforcePermission('emergency.discharge');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$case_id    = isset($_POST['case_id'])    ? (int)$_POST['case_id']    : 0;
$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;

if ($case_id <= 0 || $patient_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'case_id and patient_id are required.']);
    exit();
}

try {
    // ── PAYMENT GATE ─────────────────────────────────────────────────────────
    // Only count bills created AFTER this emergency case was registered
    // Prevents old paid bills from unlocking discharge for registered patients
    $payCheck = $conn->prepare(
        "SELECT COUNT(*) FROM billing b
         JOIN emergency_cases e ON e.id = ?
         WHERE b.patient_id = ?
           AND b.status = 'paid'
           AND b.created_at >= e.arrival_time"
    );
    $payCheck->execute([$case_id, $patient_id]);
    $paidCount = (int)$payCheck->fetchColumn();

    if ($paidCount === 0) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Cannot discharge: no paid bill found for this emergency. Go to Billing, create a bill for this visit and mark it as paid first.'
        ]);
        exit();
    }
    // ── END PAYMENT GATE ─────────────────────────────────────────────────────

    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "UPDATE emergency_cases
         SET status = 'discharged', discharged_at = NOW(), discharged_by = ?
         WHERE id = ?"
    );
    $stmt->execute([$_SESSION['user_id'], $case_id]);

    $roomStmt = $conn->prepare("SELECT room_id FROM patients WHERE id = ?");
    $roomStmt->execute([$patient_id]);
    $room = $roomStmt->fetch(PDO::FETCH_ASSOC);

    if ($room && $room['room_id']) {
        $conn->prepare("UPDATE rooms SET occupied = GREATEST(occupied - 1, 0) WHERE id = ?")
             ->execute([$room['room_id']]);
    }

    $conn->prepare(
        "UPDATE patients SET status = 'discharged', discharged_at = NOW(), room_id = NULL WHERE id = ?"
    )->execute([$patient_id]);

    $conn->commit();

    auditLog($conn, 'emergency.discharge', "emergency_case #{$case_id} patient #{$patient_id}");

    echo json_encode(['status' => 'success', 'message' => 'Patient discharged from emergency.']);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
