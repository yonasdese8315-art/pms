<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('rooms.manage');

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { echo json_encode(["status"=>"error","message"=>"Invalid room ID."]); exit(); }

try {
    $conn->prepare("DELETE FROM rooms WHERE id = ?")->execute([$id]);
    echo json_encode(["status"=>"success"]);
} catch (PDOException $e) {
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
