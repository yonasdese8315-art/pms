<?php
/**
 * patient_login.php
 * -----------------
 * Patients log in through the unified login.php (Staff tab / Patient tab).
 * This file exists only to handle direct links to patient_login.php
 * (e.g. from the receptionist's patient details page).
 *
 * If a patient session already exists → go straight to portal.
 * Otherwise → redirect to login.php.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['patient_id'])) {
    header("Location: patient_portal.php");
    exit();
}

header("Location: login.php");
exit();
