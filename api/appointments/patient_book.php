<?php
/**
 * Patient self-booking is DISABLED.
 *
 * Appointments are booked exclusively by the doctor after consultation.
 * This prevents appointment flooding, no-shows, and cancellations from
 * patients booking without medical context.
 *
 * Patients can VIEW their appointments via the portal (read-only).
 * To request an appointment, patients must contact reception.
 */
header('Content-Type: application/json');
http_response_code(403);
echo json_encode([
    'status'  => 'error',
    'message' => 'Appointment booking is not available online. Please contact reception or your doctor to schedule an appointment.'
]);
