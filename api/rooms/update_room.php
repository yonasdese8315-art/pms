<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(["status"=>"error","message"=>"Method not allowed"]); exit();
}

$id       = isset($_POST['id'])       ? (int)$_POST['id']       : 0;
$occupied = isset($_POST['occupied']) ? (int)$_POST['occupied'] : 0;
$status   = trim($_POST['status']     ?? 'available');
$notes    = trim($_POST['notes']      ?? '');

if ($id <= 0) {
    echo json_encode(["status"=>"error","message"=>"Invalid room ID."]); exit();
}

try {
    // Auto-set status based on occupied vs capacity
    $room = $conn->prepare("SELECT capacity FROM rooms WHERE id = ?");
    $room->execute([$id]);
    $r = $room->fetch();
    if ($r && $occupied >= $r['capacity']) $status = 'full';
    if ($occupied < 0) $occupied = 0;

    $conn->prepare("UPDATE rooms SET occupied=?, status=?, notes=? WHERE id=?")
         ->execute([$occupied, $status, $notes, $id]);
    echo json_encode(["status"=>"success"]);
} catch (PDOException $e) {
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
