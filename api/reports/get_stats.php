<?php
ob_start();
require_once '../../config/db.php';
require_once '../../config/auth.php';
ob_end_clean();
header('Content-Type: application/json');

enforcePermission('reports.export');

try {
    $stats = [];

    // Patient stats
    $stats['total_patients']     = (int)$conn->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $stats['active_patients']    = (int)$conn->query("SELECT COUNT(*) FROM patients WHERE status='active'")->fetchColumn();
    $stats['admitted_patients']  = (int)$conn->query("SELECT COUNT(*) FROM patients WHERE status='admitted'")->fetchColumn();
    $stats['discharged_patients']= (int)$conn->query("SELECT COUNT(*) FROM patients WHERE status='discharged'")->fetchColumn();

    // Appointment stats
    $stats['total_appointments']    = (int)$conn->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
    $stats['pending_appointments']  = (int)$conn->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
    $stats['confirmed_appointments']= (int)$conn->query("SELECT COUNT(*) FROM appointments WHERE status='confirmed'")->fetchColumn();
    $stats['completed_appointments']= (int)$conn->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn();
    $stats['cancelled_appointments']= (int)$conn->query("SELECT COUNT(*) FROM appointments WHERE status='cancelled'")->fetchColumn();

    // Billing stats
    $stats['total_bills']   = (int)$conn->query("SELECT COUNT(*) FROM billing")->fetchColumn();
    $stats['pending_bills'] = (int)$conn->query("SELECT COUNT(*) FROM billing WHERE status='pending'")->fetchColumn();
    $stats['paid_bills']    = (int)$conn->query("SELECT COUNT(*) FROM billing WHERE status='paid'")->fetchColumn();
    $stats['total_revenue'] = (float)$conn->query("SELECT COALESCE(SUM(amount),0) FROM billing WHERE status='paid'")->fetchColumn();

    // Prescription stats
    $stats['total_prescriptions']    = (int)$conn->query("SELECT COUNT(*) FROM prescriptions")->fetchColumn();
    $stats['pending_prescriptions']  = (int)$conn->query("SELECT COUNT(*) FROM prescriptions WHERE status='pending'")->fetchColumn();
    $stats['dispensed_prescriptions']= (int)$conn->query("SELECT COUNT(*) FROM prescriptions WHERE status='dispensed'")->fetchColumn();

    // Lab stats
    $stats['total_lab_tests']     = (int)$conn->query("SELECT COUNT(*) FROM lab_tests")->fetchColumn();
    $stats['completed_lab_tests'] = (int)$conn->query("SELECT COUNT(*) FROM lab_tests WHERE status='completed'")->fetchColumn();
    $stats['pending_lab_tests']   = (int)$conn->query("SELECT COUNT(*) FROM lab_tests WHERE status IN ('requested','in_progress')")->fetchColumn();

    // Room stats
    $stats['total_rooms']     = (int)$conn->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    $stats['available_rooms'] = (int)$conn->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
    $stats['full_rooms']      = (int)$conn->query("SELECT COUNT(*) FROM rooms WHERE status='full'")->fetchColumn();

    // Emergency stats
    $stats['active_emergencies'] = (int)$conn->query("SELECT COUNT(*) FROM emergency_cases WHERE status='active'")->fetchColumn();

    // Appointments by month (last 6 months)
    $monthly = $conn->query(
        "SELECT DATE_FORMAT(appointment_date,'%Y-%m') AS month, COUNT(*) AS count
         FROM appointments
         WHERE appointment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
         GROUP BY month ORDER BY month ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stats['appointments_by_month'] = $monthly;

    // Top 5 diagnoses
    $diagnoses = $conn->query(
        "SELECT diagnosis, COUNT(*) AS count
         FROM medical_records
         GROUP BY diagnosis ORDER BY count DESC LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stats['top_diagnoses'] = $diagnoses;

    echo json_encode($stats);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
