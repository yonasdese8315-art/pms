<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['loggedIn' => false]);
    exit();
}

echo json_encode([
    'loggedIn'     => true,
    'patient_id'   => $_SESSION['patient_id'],
    'patient_name' => $_SESSION['patient_name'] ?? 'Patient',
    'username'     => $_SESSION['patient_user'] ?? '',
]);
