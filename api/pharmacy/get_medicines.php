<?php
ob_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

try {
    $stmt = $conn->query("SELECT id, name, category, quantity, price FROM medicines ORDER BY name ASC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
