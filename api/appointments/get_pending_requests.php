<?php
/**
 * Returns all pending appointment requests for the receptionist dashboard.
 * Also returns the count of already-scheduled appointments on each requested day
 * so the receptionist can see the day load before confirming.
 */
header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../config/auth.php';

enforcePermission('appointments.confirm');

try {
    // Pending requests submitted by patients
    $stmt = $conn->prepare(
        "SELECT a.id, a.patient_id, a.appointment_date, a.reason, a.created_at,
                p.name AS patient_name, p.phone AS patient_phone
         FROM appointments a
         JOIN patients p ON p.id = a.patient_id
         WHERE a.status = 'pending' AND a.requested_by = 'patient'
         ORDER BY a.appointment_date ASC"
    );
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // For each request, get the day load (how many scheduled/confirmed on that day)
    // and available doctors
    foreach ($requests as &$req) {
        $day_start = date('Y-m-d 00:00:00', strtotime($req['appointment_date']));
        $day_end   = date('Y-m-d 23:59:59', strtotime($req['appointment_date']));

        $load = $conn->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE appointment_date BETWEEN ? AND ?
             AND status IN ('scheduled','confirmed')"
        );
        $load->execute([$day_start, $day_end]);
        $req['day_load'] = (int)$load->fetchColumn();
    }
    unset($req);

    // Available doctors (active)
    $docs = $conn->prepare(
        "SELECT id, full_name FROM users WHERE role = 'doctor' AND is_active = 1 ORDER BY full_name"
    );
    $docs->execute();
    $doctors = $docs->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status'   => 'success',
        'requests' => $requests,
        'doctors'  => $doctors
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
