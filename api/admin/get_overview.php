<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('staff.view');

try {
    $today = date('Y-m-d');

    $stats = [];

    // Total patients
    $stats['total_patients'] = (int)$conn->query("SELECT COUNT(*) FROM patients")->fetchColumn();

    // Total active staff (exclude patient role)
    $stats['total_staff'] = (int)$conn->query(
        "SELECT COUNT(*) FROM users WHERE role != 'patient' AND is_active = 1"
    )->fetchColumn();

    // Appointments today
    $apptStmt = $conn->prepare(
        "SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = ? AND status != 'cancelled'"
    );
    $apptStmt->execute([$today]);
    $stats['appointments_today'] = (int)$apptStmt->fetchColumn();

    // Pending bills
    $stats['pending_bills'] = (int)$conn->query(
        "SELECT COUNT(*) FROM billing WHERE status = 'pending'"
    )->fetchColumn();

    // Active emergency cases
    $stats['active_emergencies'] = (int)$conn->query(
        "SELECT COUNT(*) FROM emergency_cases WHERE status = 'active'"
    )->fetchColumn();

    // Open complaints
    $stats['open_complaints'] = (int)$conn->query(
        "SELECT COUNT(*) FROM complaints WHERE status IN ('open','in_review')"
    )->fetchColumn();

    // Available rooms
    $stats['available_rooms'] = (int)$conn->query(
        "SELECT COUNT(*) FROM rooms WHERE status = 'available'"
    )->fetchColumn();

    // Pending lab tests
    $stats['pending_lab'] = (int)$conn->query(
        "SELECT COUNT(*) FROM lab_tests WHERE status IN ('requested','in_progress')"
    )->fetchColumn();

    // Pending prescriptions
    $stats['pending_rx'] = (int)$conn->query(
        "SELECT COUNT(*) FROM prescriptions WHERE status = 'pending'"
    )->fetchColumn();

    echo json_encode($stats);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
