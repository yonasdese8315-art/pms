<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only pharmacist or admin can dispense
enforcePermission('prescriptions.dispense');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid prescription ID.']);
    exit();
}

try {
    $conn->beginTransaction();

    // Verify prescription exists and is still pending
    $rxCheck = $conn->prepare("SELECT status, patient_id FROM prescriptions WHERE id = ?");
    $rxCheck->execute([$id]);
    $rx = $rxCheck->fetch(PDO::FETCH_ASSOC);

    if (!$rx) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Prescription not found.']);
        exit();
    }
    if ($rx['status'] !== 'pending') {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => "Prescription is already '{$rx['status']}'. Cannot dispense again."]);
        exit();
    }

    // ── PAYMENT GATE ────────────────────────────────────────────────────────
    // Pharmacist must not dispense until the receptionist has marked the
    // prescription's specific invoice as paid (checked by ref_id first,
    // then falls back to any paid bill for the patient after prescription date).
    $payCheck = $conn->prepare(
        "SELECT COUNT(*) FROM billing
         WHERE (
             (ref_id = ? AND billing_type = 'prescription' AND status = 'paid')
             OR
             (patient_id = ? AND status = 'paid'
              AND created_at >= (SELECT created_at FROM prescriptions WHERE id = ?))
         )"
    );
    $payCheck->execute([$id, $rx['patient_id'], $id]);
    $paidCount = (int)$payCheck->fetchColumn();

    if ($paidCount === 0) {
        $conn->rollBack();
        echo json_encode([
            'status'  => 'error',
            'message' => 'Cannot dispense: the prescription bill has not been paid. The receptionist must create and mark the bill as paid first.'
        ]);
        exit();
    }
    // ── END PAYMENT GATE ────────────────────────────────────────────────────

    // Fetch prescription items
    $items = $conn->prepare("SELECT * FROM prescription_items WHERE prescription_id = ?");
    $items->execute([$id]);
    $meds = $items->fetchAll(PDO::FETCH_ASSOC);

    $stockErrors = [];

    foreach ($meds as $med) {
        // Match medicine by name (case-insensitive)
        $find = $conn->prepare("SELECT id, name, quantity FROM medicines WHERE name LIKE ? LIMIT 1");
        $find->execute(['%' . $med['medicine_name'] . '%']);
        $stock = $find->fetch(PDO::FETCH_ASSOC);

        if (!$stock) {
            // Medicine not in inventory — log warning but don't block
            continue;
        }

        if ($stock['quantity'] < $med['quantity']) {
            $stockErrors[] = "{$stock['name']}: need {$med['quantity']}, have {$stock['quantity']}";
            continue;
        }

        // Deduct stock — never go below 0
        $conn->prepare("UPDATE medicines SET quantity = GREATEST(quantity - ?, 0) WHERE id = ?")
             ->execute([$med['quantity'], $stock['id']]);
    }

    // Mark prescription as dispensed
    $conn->prepare(
        "UPDATE prescriptions SET status = 'dispensed', dispensed_at = NOW(), dispensed_by = ? WHERE id = ?"
    )->execute([$_SESSION['user_id'], $id]);

    $conn->commit();

    auditLog($conn, 'prescriptions.dispense', "prescription #{$id} patient #{$rx['patient_id']}");

    $response = ['status' => 'success', 'message' => 'Prescription dispensed successfully.'];
    if (!empty($stockErrors)) {
        $response['warnings'] = 'Low/missing stock for: ' . implode('; ', $stockErrors);
    }
    echo json_encode($response);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
