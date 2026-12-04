<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only doctor (cancel own) or admin
enforcePermission('prescriptions.add'); // doctor or admin

$id     = isset($_POST['id'])     ? (int)$_POST['id']   : 0;
$status = trim($_POST['status']   ?? '');

if ($id <= 0 || !in_array($status, ['pending','dispensed','cancelled'])) {
    echo json_encode(["status"=>"error","message"=>"Invalid input"]); exit();
}

try {
    $conn->prepare("UPDATE prescriptions SET status=? WHERE id=?")->execute([$status, $id]);
    echo json_encode(["status"=>"success"]);
} catch (PDOException $e) {
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
