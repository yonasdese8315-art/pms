<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only lab technicians (and admin override) can upload results
enforcePermission('lab.upload');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$test_id = isset($_POST['test_id']) ? (int)$_POST['test_id'] : 0;
$result  = trim($_POST['result'] ?? '');

if ($test_id <= 0 || $result === '') {
    echo json_encode(['status' => 'error', 'message' => 'Test ID and result are required.']);
    exit();
}

try {
    // Verify the test exists
    $check = $conn->prepare("SELECT id, status, patient_id FROM lab_tests WHERE id = ?");
    $check->execute([$test_id]);
    $test = $check->fetch(PDO::FETCH_ASSOC);

    if (!$test) {
        echo json_encode(['status' => 'error', 'message' => 'Lab test not found.']);
        exit();
    }
    if ($test['status'] === 'completed') {
        echo json_encode(['status' => 'error', 'message' => 'Result already submitted. Cannot edit a completed test.']);
        exit();
    }
    if ($test['status'] === 'cancelled') {
        echo json_encode(['status' => 'error', 'message' => 'Cannot upload result for a cancelled test.']);
        exit();
    }

    // ── PAYMENT GATE ────────────────────────────────────────────────────────
    // Lab technician cannot upload result until the specific lab test bill is paid.
    // We check for a paid invoice where billing_type = 'lab_test' AND ref_id = this test id.
    $payCheck = $conn->prepare(
        "SELECT COUNT(*) FROM billing
         WHERE ref_id = ? AND billing_type = 'lab_test' AND status = 'paid'"
    );
    $payCheck->execute([$test_id]);
    $paidCount = (int)$payCheck->fetchColumn();

    if ($paidCount === 0) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Cannot upload result: the lab test bill has not been paid. The receptionist must create and mark the bill as paid first.'
        ]);
        exit();
    }
    // ── END PAYMENT GATE ────────────────────────────────────────────────────

    // Lab technician writes the result — this is a lab report, NOT a medical record.
    // Medical records (diagnosis, treatment) are written by doctors only.
    $stmt = $conn->prepare(
        "UPDATE lab_tests
         SET result = ?, status = 'completed', completed_at = NOW(), completed_by = ?
         WHERE id = ?"
    );
    $stmt->execute([$result, $_SESSION['user_id'], $test_id]);

    auditLog($conn, 'lab.upload', "lab_test #{$test_id} patient #{$test['patient_id']}");

    echo json_encode(['status' => 'success', 'message' => 'Lab result uploaded successfully.']);
} catch (PDOException $e) {
    error_log('Lab result upload error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Could not upload result. Please try again.']);
}
