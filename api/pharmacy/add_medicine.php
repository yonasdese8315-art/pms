<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only pharmacist and admin can add medicines
enforcePermission('pharmacy.add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$name     = trim($_POST['name']     ?? '');
$category = trim($_POST['category'] ?? '');
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity']   : 0;
$price    = isset($_POST['price'])    ? (float)$_POST['price']    : 0;

if (empty($name)) {
    echo json_encode(['status' => 'error', 'message' => 'Medicine name is required.']);
    exit();
}

try {
    $conn->prepare("INSERT INTO medicines (name, category, quantity, price) VALUES (?, ?, ?, ?)")
         ->execute([$name, $category, $quantity, $price]);

    auditLog($conn, 'pharmacy.add', "medicine '{$name}'");

    echo json_encode(['status' => 'success', 'message' => "Medicine '{$name}' registered successfully."]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
