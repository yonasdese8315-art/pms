<?php
/**
 * mark_paid_by_patient.php
 * Finds the most recent pending bill for a patient and marks it paid.
 * Used by the emergency card "Mark Bill as Paid" button.
 */
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('billing.mark_paid');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']); exit();
}

$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
if ($patient_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid patient ID.']); exit();
}

try {
    // Find the most recent pending bill for this patient
    $stmt = $conn->prepare(
        "SELECT id, amount FROM billing
         WHERE patient_id = ? AND status = 'pending'
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$patient_id]);
    $bill = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bill) {
        echo json_encode(['status' => 'error', 'message' => 'No pending bill found. Create a bill first.']); exit();
    }

    $conn->prepare("UPDATE billing SET status = 'paid', paid_at = NOW() WHERE id = ?")
         ->execute([$bill['id']]);

    auditLog($conn, 'billing.mark_paid', "invoice #{$bill['id']} patient #{$patient_id}");

    echo json_encode([
        'status'  => 'success',
        'message' => 'Bill #INV-' . $bill['id'] . ' marked as paid.',
        'bill_id' => $bill['id'],
        'amount'  => $bill['amount']
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
