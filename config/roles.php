<?php
/**
 * RBAC Role Definitions
 * ─────────────────────
 * Each role has:
 *   label       — display name
 *   color       — badge colour (hex)
 *   permissions — array of permission strings checked by enforcePermission()
 *
 * Permission naming convention:  <module>.<action>
 * Actions: view | add | edit | delete | manage | dispense | discharge | export | request | upload
 *
 * Actors
 * ──────
 * admin          — system owner, full control except writing clinical data
 * doctor         — clinical authority: diagnosis, records, prescriptions, lab requests
 * receptionist   — front-desk: patients, appointments, billing, emergency registration
 * pharmacist     — medication authority: dispense prescriptions, manage stock
 * lab_technician — diagnostic authority: process lab tests, upload results
 * patient        — self-service portal: view own data only
 */

define('ROLES', [

    // ─── ADMINISTRATOR ───────────────────────────────────────────────────────
    // Admin manages the SYSTEM — not clinical operations.
    // Admin: create/remove staff, view complaints, see hospital overview.
    // Admin does NOT add patients, write prescriptions, dispense medicine,
    // create bills, or perform any clinical/front-desk work.
    'admin' => [
        'label'       => 'Administrator',
        'color'       => '#7c3aed',
        'permissions' => [
            // Staff management — the core admin job
            'staff.view', 'staff.manage', 'staff.remove',
            // Complaints — receive and reply to patient complaints
            'complaints.view', 'complaints.reply',
            // Overview — read-only view of all modules for monitoring
            'patients.view',
            'appointments.view',
            'emergency.view',
            'records.view',
            'prescriptions.view',
            'pharmacy.view',
            'billing.view',
            'rooms.view',
            'lab.view',
            // Reports
            'reports.export',
        ]
    ],

    // ─── DOCTOR ──────────────────────────────────────────────────────────────
    // Doctor: views patients (cannot add), books appointments for patients,
    // views emergency cases (cannot register), writes medical records,
    // writes prescriptions, requests lab tests, views lab results.
    // NO pharmacy access — pharmacist handles that.
    'doctor' => [
        'label'       => 'Doctor',
        'color'       => '#0369a1',
        'permissions' => [
            // Patients — view only (receptionist adds patients)
            'patients.view',
            // Appointments — doctor books follow-up appointments directly + can extend/cancel their own
            'appointments.view', 'appointments.add',
            'appointments.extend', 'appointments.cancel',
            // Emergency — view active cases only (receptionist registers emergency)
            'emergency.view',
            // Medical records — full clinical write + update diagnosis
            'records.view', 'records.add', 'records.update',
            // Prescriptions — write for pharmacist to dispense
            'prescriptions.view', 'prescriptions.add', 'prescriptions.update',
            // Lab — request tests + view results from lab technician
            'lab.view', 'lab.request',
            // Rooms — read-only
            'rooms.view',
        ]
    ],

    'receptionist' => [
        'label'       => 'Receptionist',
        'color'       => '#065f46',
        'permissions' => [
            // Patients — add new patients (register at front desk) + view all
            'patients.view', 'patients.add',
            // Appointments — confirm patient requests, view all, book directly on behalf of patient
            // cancel/reschedule ONLY appointments they booked (not patient-requested or doctor follow-ups)
            'appointments.view', 'appointments.add', 'appointments.confirm',
            'appointments.cancel', 'appointments.extend',
            // Emergency — register AND discharge (after payment confirmed)
            'emergency.view', 'emergency.add', 'emergency.discharge',
            // Billing — full front-desk billing
            'billing.view', 'billing.create', 'billing.mark_paid',
            // Rooms — view, assign to patient, announce when free
            'rooms.view', 'rooms.assign',
            // Reports — export patient list (administrative task)
            'reports.export',
        ]
    ],

    // ─── PHARMACIST ──────────────────────────────────────────────────────────
    'pharmacist' => [
        'label'       => 'Pharmacist',
        'color'       => '#92400e',
        'permissions' => [
            // Prescriptions — view pending + dispense only after payment confirmed
            'prescriptions.view', 'prescriptions.dispense',
            // Pharmacy — full inventory management (add, view, update stock)
            'pharmacy.view', 'pharmacy.add', 'pharmacy.update_stock',
            // Billing — READ ONLY to verify receptionist has marked invoice as paid
            'billing.view',
            // Lab — view lab results to know what medicines relate to test outcomes
            'lab.view',
        ]
    ],

    // ─── LAB TECHNICIAN ──────────────────────────────────────────────────────
    'lab_technician' => [
        'label'       => 'Lab Technician',
        'color'       => '#0f766e',
        'permissions' => [
            // Patients — basic info only (to identify test subject)
            'patients.view',
            // Lab — view doctor-requested tests, process and upload results
            // Cannot request tests (doctor only) and cannot write medical records (doctor only)
            'lab.view', 'lab.upload', 'lab.update_status',
            // Billing — READ ONLY to verify payment before starting a test
            // Cannot create or mark paid — receptionist handles that
            'billing.view',
        ]
    ],

    // ─── PATIENT (PORTAL) ────────────────────────────────────────────────────
    // Patient: views their own profile, requests appointments (pending until reception confirms),
    // can cancel or extend their own pending/scheduled appointments,
    // views their own billing, submits complaints to admin.
    'patient' => [
        'label'       => 'Patient',
        'color'       => '#0891b2',
        'permissions' => [
            // Identity — view own patient ID and profile
            'patient.view_profile',
            'patient.update_profile',        // update phone + address only
            // Appointments — request (pending), view own, cancel own, extend own
            'patient.view_own_appointments',
            'patient.request_appointment',
            'patient.cancel_appointment',
            'patient.extend_appointment',
            // Billing — view own invoices only
            'patient.view_own_billing',
            // Complaints — submit and track own complaints to admin
            'patient.submit_complaint',
            'patient.view_own_complaints',
        ]
    ],

]);
