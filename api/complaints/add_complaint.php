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
$subject    = trim($_POST['subject'] ?? '');
$message    = trim($_POST['message'] ?? '');

if (empty($subject) || empty($message)) {
    echo json_encode(['status' => 'error', 'message' => 'Subject and message are required.']);
    exit();
}
if (strlen($subject) > 200) {
    echo json_encode(['status' => 'error', 'message' => 'Subject must be 200 characters or less.']);
    exit();
}

try {
    $stmt = $conn->prepare(
        "INSERT INTO complaints (patient_id, subject, message) VALUES (?, ?, ?)"
    );
    $stmt->execute([$patient_id, $subject, $message]);
    $id = $conn->lastInsertId();

    echo json_encode([
        'status'  => 'success',
        'id'      => $id,
        'message' => 'Complaint submitted successfully. The admin will review it shortly.'
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
