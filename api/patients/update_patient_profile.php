<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'POST required.']);
    exit();
}

$patient_id = (int)$_SESSION['patient_id'];

// Patients may only update phone and address — nothing clinical
$phone   = trim($_POST['phone']   ?? '');
$address = trim($_POST['address'] ?? '');

if (empty($phone) && empty($address)) {
    echo json_encode(['status' => 'error', 'message' => 'Provide at least phone or address to update.']);
    exit();
}

// Validate Ethiopian phone if provided
if (!empty($phone)) {
    $phone_clean = preg_replace('/\s+/', '', $phone);
    if (!preg_match('/^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$/', $phone_clean)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone must be a valid Ethiopian number (e.g. 0912345678 or +251912345678).']);
        exit();
    }
    $phone = $phone_clean;
}

try {
    $conn->prepare("UPDATE patients SET phone = ?, address = ? WHERE id = ?")
         ->execute([$phone, $address, $patient_id]);

    echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
