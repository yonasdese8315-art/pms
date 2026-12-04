<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

// Only receptionist and admin can export patient data
enforcePermission('reports.export');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=patients_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');

try {
    $result   = $conn->query("SELECT * FROM patients LIMIT 1");
    $firstRow = $result->fetch(PDO::FETCH_ASSOC);
    if ($firstRow) {
        fputcsv($output, array_keys($firstRow));
        $stmt = $conn->query("SELECT * FROM patients");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    } else {
        fputcsv($output, ["No patients found."]);
    }
} catch (PDOException $e) {
    fputcsv($output, ["Error", $e->getMessage()]);
}

fclose($output);
exit();
?>
