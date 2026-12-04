<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) { echo json_encode([]); exit(); }

try {
    $stmt = $conn->prepare("SELECT id, name, dob, gender, phone, blood_group, status
                            FROM patients
                            WHERE name LIKE ? OR phone LIKE ? OR id = ?
                            ORDER BY name ASC LIMIT 20");
    $like = "%$q%";
    $stmt->execute([$like, $like, is_numeric($q) ? (int)$q : 0]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
