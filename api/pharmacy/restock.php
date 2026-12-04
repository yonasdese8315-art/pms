<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only pharmacist and admin can restock medicines
enforcePermission('pharmacy.update_stock');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$medicine_id = isset($_POST['medicine_id']) ? (int)$_POST['medicine_id'] : 0;
$quantity    = isset($_POST['quantity'])    ? (int)$_POST['quantity']    : 0;
$action      = trim($_POST['action'] ?? 'add'); // 'add' or 'set'

if ($medicine_id <= 0 || $quantity < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid medicine ID or quantity.']);
    exit();
}

try {
    // Verify medicine exists
    $check = $conn->prepare("SELECT id, name, quantity FROM medicines WHERE id = ?");
    $check->execute([$medicine_id]);
    $med = $check->fetch(PDO::FETCH_ASSOC);

    if (!$med) {
        echo json_encode(['status' => 'error', 'message' => 'Medicine not found.']);
        exit();
    }

    if ($action === 'set') {
        $conn->prepare("UPDATE medicines SET quantity = ? WHERE id = ?")
             ->execute([$quantity, $medicine_id]);
        $newQty = $quantity;
    } else {
        // Default: add to existing stock
        $conn->prepare("UPDATE medicines SET quantity = quantity + ? WHERE id = ?")
             ->execute([$quantity, $medicine_id]);
        $newQty = $med['quantity'] + $quantity;
    }

    auditLog($conn, "pharmacy.restock.{$action}", "{$med['name']} qty={$quantity}");

    echo json_encode([
        'status'      => 'success',
        'message'     => "Stock updated for {$med['name']}.",
        'new_quantity' => $newQty
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
