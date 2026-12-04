<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('billing.mark_paid');

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid invoice ID.']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT status FROM billing WHERE id = ?");
    $stmt->execute([$id]);
    $bill = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bill) {
        echo json_encode(['status' => 'error', 'message' => 'Invoice not found.']);
        exit();
    }
    if ($bill['status'] === 'paid') {
        echo json_encode(['status' => 'error', 'message' => 'Already paid.']);
        exit();
    }
    if ($bill['status'] === 'cancelled') {
        echo json_encode(['status' => 'error', 'message' => 'Cannot pay a cancelled invoice.']);
        exit();
    }

    $conn->prepare("UPDATE billing SET status='paid', paid_at=NOW() WHERE id=?")
         ->execute([$id]);

    auditLog($conn, 'billing.mark_paid', "invoice #$id");

    echo json_encode(['status' => 'success', 'message' => 'Invoice marked as paid.']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong.']);
}
