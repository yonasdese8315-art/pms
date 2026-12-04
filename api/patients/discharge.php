<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { echo json_encode(["status"=>"error","message"=>"Not logged in"]); exit(); }

$id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
if ($id <= 0) { echo json_encode(["status"=>"error","message"=>"Invalid patient ID"]); exit(); }

try {
    // Get room_id to free up the room
    $p = $conn->prepare("SELECT room_id FROM patients WHERE id=?");
    $p->execute([$id]);
    $patient = $p->fetch();

    $conn->beginTransaction();

    // Update patient status
    $conn->prepare("UPDATE patients SET status='discharged', discharged_at=NOW(), room_id=NULL WHERE id=?")
         ->execute([$id]);

    // Free the room
    if ($patient && $patient['room_id']) {
        $conn->prepare("UPDATE rooms SET occupied=GREATEST(0,occupied-1), status=IF(occupied-1>=capacity,'full','available') WHERE id=?")
             ->execute([$patient['room_id']]);
    }

    $conn->commit();
    echo json_encode(["status"=>"success"]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
