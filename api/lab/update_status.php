<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Lab technicians update test status (requested → in_progress)
enforcePermission('lab.update_status');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$test_id    = isset($_POST['test_id']) ? (int)$_POST['test_id'] : 0;
$new_status = trim($_POST['status'] ?? '');
$allowed    = ['requested', 'in_progress', 'cancelled'];

if ($test_id <= 0 || !in_array($new_status, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid test ID or status.']);
    exit();
}

try {
    // Fetch the test to get patient_id
    $check = $conn->prepare("SELECT id, status, patient_id FROM lab_tests WHERE id = ?");
    $check->execute([$test_id]);
    $test = $check->fetch(PDO::FETCH_ASSOC);

    if (!$test) {
        echo json_encode(['status' => 'error', 'message' => 'Lab test not found.']);
        exit();
    }

    // ── PAYMENT GATE ────────────────────────────────────────────────────────
    // Lab technician cannot start a test until the specific lab test bill is paid.
    if ($new_status === 'in_progress') {
        $payCheck = $conn->prepare(
            "SELECT COUNT(*) FROM billing
             WHERE ref_id = ? AND billing_type = 'lab_test' AND status = 'paid'"
        );
        $payCheck->execute([$test_id]);
        $paidCount = (int)$payCheck->fetchColumn();

        if ($paidCount === 0) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Cannot start test: the lab test bill has not been paid. The receptionist must create and mark the bill as paid first.'
            ]);
            exit();
        }
    }
    // ── END PAYMENT GATE ────────────────────────────────────────────────────

    $stmt = $conn->prepare("UPDATE lab_tests SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $test_id]);

    auditLog($conn, "lab.status.{$new_status}", "lab_test #{$test_id}");

    echo json_encode(['status' => 'success', 'message' => "Test status updated to '{$new_status}'."]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
