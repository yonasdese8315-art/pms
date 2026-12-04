<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('rooms.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(["status"=>"error","message"=>"Method not allowed"]); exit();
}

$room_number = trim($_POST['room_number'] ?? '');
$room_type   = trim($_POST['room_type']   ?? 'General Ward');
$capacity    = isset($_POST['capacity'])  ? (int)$_POST['capacity'] : 1;
$notes       = trim($_POST['notes']       ?? '');

if (empty($room_number)) {
    echo json_encode(["status"=>"error","message"=>"Room number is required."]); exit();
}

try {
    $conn->prepare("INSERT INTO rooms (room_number, room_type, capacity, occupied, status, notes) VALUES (?, ?, ?, 0, 'available', ?)")
         ->execute([$room_number, $room_type, $capacity, $notes]);
    echo json_encode(["status"=>"success", "id"=>$conn->lastInsertId()]);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(["status"=>"error","message"=>"Room number already exists."]);
    } else {
        echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
    }
}
?>
