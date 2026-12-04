<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}
// Admin has their own dedicated panel — redirect them away from dashboard
if ($_SESSION['role'] === 'admin') {
    header("Location: admin.php"); exit();
}
$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role     = htmlspecialchars($_SESSION['role']     ?? 'staff');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        // If opened via file:// instead of http://, redirect to correct URL
        if (window.location.protocol === 'file:') {
            window.location.href = 'http://localhost/pms/dashboard.php';
        }
        // Inject session data so JS can use it immediately (no extra fetch needed)
        window.SESSION = { username: "<?= $username ?>", role: "<?= $role ?>", user_id: <?= (int)($_SESSION['user_id'] ?? 0) ?> };
    </script>
</head>
<body>
<div class="dashboard-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-logo">
                <div class="sidebar-logo-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="sidebar-logo-text">HealthCare <span>PMS</span></div>
            </a>
            <div id="role-badge"></div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Home</a></li>
                <li class="nav-patients"><a href="dashboard.php#patients-section"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li class="nav-appointments"><a href="dashboard.php#appointments-section"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li class="nav-emergency"><a href="dashboard.php#emergency-section"><i class="fas fa-ambulance"></i> Emergency</a></li>
                <li class="nav-records"><a href="dashboard.php#records-section"><i class="fas fa-notes-medical"></i> Medical Records</a></li>
                <li class="nav-prescriptions"><a href="prescriptions.php"><i class="fas fa-prescription-bottle-alt"></i> Prescriptions</a></li>
                <li class="nav-lab"><a href="dashboard.php#lab-section"><i class="fas fa-flask"></i> Lab Tests</a></li>
                <li class="nav-pharmacy"><a href="pharmacy.html"><i class="fas fa-pills"></i> Pharmacy</a></li>
                <li class="nav-billing"><a href="billing.html"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li class="nav-rooms"><a href="dashboard.php#room-section"><i class="fas fa-bed"></i> Rooms</a></li>
                <li id="nav-reports-link" style="display:none;"><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <?php if ($role === 'admin'): ?>
                <li class="nav-admin"><a href="admin.php"><i class="fas fa-shield-alt"></i> Admin Panel</a></li>
                <?php endif; ?>
                <li><a href="#" onclick="logout(); return false;" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <div class="top-header">
            <div>
                <span>Welcome, <strong id="welcome-name"><?= $username ?></strong></span>
                <span id="role-label" style="margin-left:10px;font-size:.78rem;padding:3px 12px;border-radius:20px;background:#fef2f2;color:#E74C3C;font-weight:700;border:1px solid #fecaca;">
                    <?= ucfirst($role) ?>
                </span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <!-- Export CSV — receptionist only (administrative task, not clinical) -->
                <a id="btn-export-csv" href="api/reports/export_patients.php" class="btn-secondary" style="text-decoration:none;font-size:.82rem;padding:.45rem .9rem;display:none;">
                    <i class="fas fa-file-export"></i> Export CSV
                </a>
                <!-- Book Appointment — doctor + receptionist -->
                <button id="btn-book-appt" onclick="openModal('appointmentModal')" class="btn-primary" style="font-size:.82rem;padding:.45rem .9rem;background:#28a745;display:none;">
                    <i class="fas fa-calendar-alt"></i> Book Appointment
                </button>
            </div>
        </div>

        <div id="dash-msg" style="display:none;" class="alert"></div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card nav-patients">
                <i class="fas fa-users" style="color:#E74C3C;font-size:2rem;"></i>
                <div class="stat-info"><h3 id="stat-patients">0</h3><p>Total Patients</p></div>
            </div>
            <div class="stat-card nav-appointments">
                <i class="fas fa-calendar-check" style="color:#10b981;font-size:2rem;"></i>
                <div class="stat-info"><h3 id="stat-appointments">0</h3><p>Appointments</p></div>
            </div>
            <div class="stat-card nav-rooms">
                <i class="fas fa-bed" style="color:#6366f1;font-size:2rem;"></i>
                <div class="stat-info"><h3 id="stat-rooms">0</h3><p>Available Rooms</p></div>
            </div>
        </div>

        <!-- OVERVIEW ROW -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">
            <div class="recent-table-container nav-patients">
                <div class="section-header">
                    <h2><i class="fas fa-user-injured" style="color:#3b82f6;margin-right:6px;"></i>Recent Patients</h2>
                    <a href="#patients-section" style="font-size:.8rem;color:var(--primary);">View all →</a>
                </div>
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Gender</th></tr></thead>
                    <tbody id="recent-patients-body"><tr><td colspan="3" style="text-align:center;color:#94a3b8;">Loading...</td></tr></tbody>
                </table>
            </div>
            <div class="recent-table-container nav-appointments">
                <div class="section-header">
                    <h2><i class="fas fa-clock" style="color:#10b981;margin-right:6px;"></i>Upcoming Appointments</h2>
                    <a href="#appointments-section" style="font-size:.8rem;color:var(--primary);">View all →</a>
                </div>
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Patient</th><th>Status</th></tr></thead>
                    <tbody id="upcoming-appointments-body"><tr><td colspan="3" style="text-align:center;color:#94a3b8;">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- RECENT MEDICAL RECORDS -->
        <div class="recent-table-container nav-records" id="records-section">
            <div class="section-header">
                <h2><i class="fas fa-notes-medical" style="color:#e11d48;margin-right:6px;"></i>Recent Medical Records</h2>
                <span style="font-size:.8rem;color:#94a3b8;">Latest 5 visits</span>
            </div>
            <table class="data-table">
                <thead><tr><th>Patient</th><th>Diagnosis</th><th>Doctor</th><th>Visit Date</th></tr></thead>
                <tbody id="recent-records-body"><tr><td colspan="4" style="text-align:center;color:#94a3b8;">Loading...</td></tr></tbody>
            </table>
        </div>

        <!-- ALL PATIENTS -->
        <div id="patients-section" class="recent-table-container nav-patients">
            <div class="section-header">
                <h2><i class="fas fa-user-injured" style="color:#3b82f6;margin-right:6px;"></i>All Patient Records</h2>
                <div style="display:flex;gap:.5rem;align-items:center;">
                    <button id="btn-add-patient" onclick="openModal('addPatientModal')" class="btn-primary" style="font-size:.82rem;padding:.45rem .9rem;display:none;">
                        <i class="fas fa-user-plus"></i> Add Patient
                    </button>
                    <input type="text" id="patient-search" placeholder="Search name or phone..."
                        oninput="filterPatients()"
                        style="padding:.4rem .75rem;border:1px solid #e2e8f0;border-radius:6px;font-size:.85rem;width:200px;">
                </div>
            </div>
            <table class="data-table">
                <thead><tr><th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Phone</th><th>Blood Group</th><th>Action</th></tr></thead>
                <tbody id="patient-table-body"><tr><td colspan="7" style="text-align:center;color:#94a3b8;">Loading...</td></tr></tbody>
            </table>
        </div>

        <!-- PENDING APPOINTMENT REQUESTS — receptionist only -->
        <div id="pending-requests-section" class="recent-table-container nav-appointments" style="display:none;margin-bottom:1.5rem;border-left:4px solid #f59e0b;">
            <div class="section-header">
                <h2><i class="fas fa-clock" style="color:#f59e0b;margin-right:6px;"></i>Pending Appointment Requests
                    <span id="pending-count-badge" style="background:#f59e0b;color:white;border-radius:20px;padding:1px 9px;font-size:.72rem;font-weight:700;margin-left:8px;vertical-align:middle;"></span>
                </h2>
                <button onclick="loadPendingRequests()" style="background:none;border:none;color:#f59e0b;cursor:pointer;font-size:.82rem;">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <div style="background:#fffbeb;border-radius:6px;padding:.6rem 1rem;margin-bottom:.75rem;font-size:.82rem;color:#92400e;border-left:3px solid #f59e0b;">
                <i class="fas fa-info-circle"></i>
                Review each patient's preferred time, check the day load, assign a doctor, and confirm.
            </div>
            <div id="pending-requests-list">
                <div style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</div>
            </div>
        </div>

        <!-- Confirm Appointment Modal (receptionist) -->
        <div id="confirmApptModal" class="modal">
            <div class="modal-box" style="max-width:480px;">
                <h2><i class="fas fa-calendar-check" style="color:#10b981;margin-right:8px;"></i>Confirm Appointment</h2>
                <div style="background:#f0fdf4;border-radius:6px;padding:.6rem .9rem;margin-bottom:.75rem;font-size:.82rem;color:#065f46;border-left:3px solid #10b981;">
                    <i class="fas fa-info-circle"></i>
                    You can adjust the date/time from the patient's preferred time if needed.
                </div>
                <form id="confirmApptForm">
                    <input type="hidden" id="confirm-appt-id" name="id">
                    <div id="confirm-patient-info" style="background:#f8fafc;border-radius:8px;padding:.75rem;margin-bottom:.75rem;font-size:.85rem;color:#374151;"></div>
                    <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Assign Doctor *</label>
                    <select name="doctor_id" id="confirm-doctor-select" required>
                        <option value="">-- Select Doctor --</option>
                    </select>
                    <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Confirmed Date & Time *</label>
                    <input type="datetime-local" name="final_date" id="confirm-final-date" required>
                    <div class="modal-footer">
                        <button type="submit" class="btn-primary full-width" style="background:#10b981;">
                            <i class="fas fa-check"></i> Confirm & Schedule
                        </button>
                        <button type="button" class="btn-cancel" onclick="closeModal('confirmApptModal')">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Cancel Appointment Modal (receptionist/doctor) -->
        <div id="cancelApptModal" class="modal">
            <div class="modal-box" style="max-width:420px;">
                <h2><i class="fas fa-times-circle" style="color:#ef4444;margin-right:8px;"></i>Cancel Appointment</h2>
                <form id="cancelApptForm">
                    <input type="hidden" id="cancel-appt-id" name="id">
                    <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Reason for Cancellation *</label>
                    <textarea name="cancel_reason" id="cancel-reason-text" placeholder="Explain why this appointment is being cancelled..." required style="height:90px;"></textarea>
                    <div class="modal-footer">
                        <button type="submit" class="btn-primary full-width" style="background:#ef4444;">
                            <i class="fas fa-times"></i> Confirm Cancellation
                        </button>
                        <button type="button" class="btn-cancel" onclick="closeModal('cancelApptModal')">Go Back</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Extend/Reschedule Appointment Modal (receptionist/doctor) -->
        <div id="extendApptModal" class="modal">
            <div class="modal-box" style="max-width:420px;">
                <h2><i class="fas fa-calendar-alt" style="color:#f59e0b;margin-right:8px;"></i>Reschedule Appointment</h2>
                <form id="extendApptForm">
                    <input type="hidden" id="extend-appt-id" name="id">
                    <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">New Date & Time *</label>
                    <input type="datetime-local" name="new_date" id="extend-new-date" required>
                    <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Reason for Rescheduling *</label>
                    <textarea name="extend_reason" id="extend-reason-text" placeholder="Why is this appointment being rescheduled?" required style="height:80px;"></textarea>
                    <div class="modal-footer">
                        <button type="submit" class="btn-primary full-width" style="background:#f59e0b;">
                            <i class="fas fa-calendar-check"></i> Reschedule
                        </button>
                        <button type="button" class="btn-cancel" onclick="closeModal('extendApptModal')">Go Back</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ALL APPOINTMENTS -->
        <div id="appointments-section" class="recent-table-container nav-appointments">
            <div class="section-header">
                <h2><i class="fas fa-calendar-check" style="color:#10b981;margin-right:6px;"></i>All Appointments</h2>
                <!-- Book Appointment — doctor + receptionist -->
                <button id="btn-book-appt-section" onclick="openModal('appointmentModal')" class="btn-primary" style="font-size:.82rem;padding:.45rem .9rem;background:#28a745;display:none;">
                    <i class="fas fa-plus"></i> Book Appointment
                </button>
            </div>
            <table class="data-table">
                <thead><tr><th>Date & Time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
                <tbody id="appointment-table-body"><tr><td colspan="6" style="text-align:center;color:#94a3b8;">Loading...</td></tr></tbody>
            </table>
        </div>

        <!-- LAB TESTS (doctor only) -->
        <div id="lab-section" class="recent-table-container nav-lab" style="margin-bottom:1.5rem;">
            <div class="section-header">
                <h2><i class="fas fa-flask" style="color:#0f766e;margin-right:6px;"></i>Lab Test Requests</h2>
                <button onclick="openModal('labRequestModal')" class="btn-primary" style="font-size:.82rem;padding:.45rem .9rem;background:#0f766e;">
                    <i class="fas fa-plus"></i> Request Lab Test
                </button>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Test Name</th>
                        <th>Notes</th>
                        <th>Requested</th>
                        <th>Status</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody id="lab-tests-body">
                    <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- ROOM MANAGEMENT -->
        <div id="room-section" class="recent-table-container nav-rooms">
            <div class="section-header">
                <h2><i class="fas fa-bed" style="color:#8b5cf6;margin-right:6px;"></i>Room Management</h2>
                <button id="btn-add-room" onclick="openModal('roomModal')" class="btn-primary nav-admin" style="font-size:.82rem;padding:.45rem .9rem;background:#8b5cf6;">
                    <i class="fas fa-plus"></i> Add Room
                </button>
            </div>
            <div id="room-grid" class="room-grid">
                <div style="text-align:center;color:#94a3b8;padding:2rem;grid-column:1/-1;">Loading rooms...</div>
            </div>
        </div>

        <!-- EMERGENCY SECTION — receptionist registers, doctor views -->
        <div id="emergency-section" class="recent-table-container nav-emergency" style="margin-bottom:1.5rem;">
            <div class="section-header">
                <h2><i class="fas fa-ambulance" style="color:#ef4444;margin-right:6px;"></i>Live Emergency Feed</h2>
                <!-- Register button — receptionist only -->
                <button id="btn-emergency-register" class="btn-primary" onclick="openEmergencyModal()"
                    style="background:#ef4444;font-size:.82rem;padding:.45rem .9rem;display:none;">
                    <i class="fas fa-plus"></i> New Emergency
                </button>
            </div>
            <div id="emergency-feed" class="emergency-grid" style="padding:.5rem 0;">
                <div style="text-align:center;color:#94a3b8;padding:2rem;grid-column:1/-1;">Loading...</div>
            </div>
        </div>

    </main>
</div>

<!-- BOOK APPOINTMENT MODAL -->
<div id="appointmentModal" class="modal">
    <div class="modal-box">
        <h2><i class="fas fa-calendar-alt" style="color:#28a745;margin-right:8px;"></i>Book Appointment</h2>
        <form id="appointmentForm">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Patient *</label>
            <select name="patient_id" id="appt-patient-select" required>
                <option value="">-- Select Patient --</option>
            </select>

            <!-- Doctor selector — shown for receptionist, hidden for doctor (auto-assigned) -->
            <div id="appt-doctor-row" style="display:none;">
                <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Assign Doctor *</label>
                <select name="doctor_id" id="appt-doctor-select">
                    <option value="">-- Select Doctor --</option>
                </select>
            </div>

            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Date & Time *</label>
            <input type="datetime-local" name="appointment_date" id="appt-date-input" required>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Reason</label>
            <textarea name="reason" placeholder="Reason for visit..." style="height:80px;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#28a745;"><i class="fas fa-check"></i> Confirm Appointment</button>
                <button type="button" class="btn-cancel" onclick="closeModal('appointmentModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>
<!-- ADD ROOM MODAL -->
<div id="roomModal" class="modal">
    <div class="modal-box">
        <h2><i class="fas fa-bed" style="color:#8b5cf6;margin-right:8px;"></i>Add New Room</h2>
        <form id="roomForm">
            <input type="text" name="room_number" placeholder="Room Number (e.g. W-104) *" required>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.5rem;margin-bottom:4px;">Room Type *</label>
            <select name="room_type">
                <option value="General Ward">General Ward</option>
                <option value="ICU">ICU</option>
                <option value="Maternity">Maternity</option>
                <option value="Surgery">Surgery</option>
                <option value="Private">Private</option>
                <option value="Emergency">Emergency</option>
            </select>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.5rem;margin-bottom:4px;">Capacity (beds)</label>
            <input type="number" name="capacity" min="1" max="20" value="1">
            <textarea name="notes" placeholder="Notes (optional)" style="height:60px;margin-top:.5rem;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#8b5cf6;"><i class="fas fa-save"></i> Save Room</button>
                <button type="button" class="btn-cancel" onclick="closeModal('roomModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- UPDATE ROOM MODAL -->
<div id="updateRoomModal" class="modal">
    <div class="modal-box">
        <h2><i class="fas fa-edit" style="color:#8b5cf6;margin-right:8px;"></i>Update Room</h2>
        <form id="updateRoomForm">
            <input type="hidden" name="id" id="update-room-id">
            <p id="update-room-name" style="font-weight:600;color:var(--dark);margin-bottom:1rem;font-size:1rem;"></p>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Occupied Beds</label>
            <input type="number" name="occupied" id="update-room-occupied" min="0">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.5rem;margin-bottom:4px;">Status</label>
            <select name="status" id="update-room-status">
                <option value="available">Available</option>
                <option value="full">Full</option>
                <option value="maintenance">Under Maintenance</option>
            </select>
            <textarea name="notes" id="update-room-notes" placeholder="Notes..." style="height:60px;margin-top:.5rem;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#8b5cf6;"><i class="fas fa-save"></i> Update Room</button>
                <button type="button" class="btn-cancel" onclick="closeModal('updateRoomModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>
<!-- EMERGENCY REGISTRATION MODAL -->
<div id="emergency-modal" class="modal">
    <div class="modal-box" style="max-width:500px;">
        <h2><i class="fas fa-ambulance" style="color:#ef4444;margin-right:8px;"></i>Emergency Triage</h2>
        <div style="background:#fef2f2;border-radius:6px;padding:.6rem .9rem;margin-bottom:.75rem;font-size:.82rem;color:#991b1b;border-left:3px solid #ef4444;">
            <i class="fas fa-exclamation-triangle"></i>
            Register a patient for emergency care. Assign triage level and room immediately.
        </div>

        <!-- Toggle: existing vs walk-in -->
        <div style="display:flex;gap:.5rem;margin-bottom:1rem;">
            <button type="button" id="emg-tab-existing" onclick="switchEmgTab('existing')"
                style="flex:1;padding:.45rem;border-radius:6px;border:2px solid #ef4444;background:#ef4444;color:white;font-size:.82rem;font-weight:600;cursor:pointer;">
                <i class="fas fa-search"></i> Existing Patient
            </button>
            <button type="button" id="emg-tab-walkin" onclick="switchEmgTab('walkin')"
                style="flex:1;padding:.45rem;border-radius:6px;border:2px solid #e2e8f0;background:white;color:#64748b;font-size:.82rem;font-weight:600;cursor:pointer;">
                <i class="fas fa-user-plus"></i> Walk-in (Not Registered)
            </button>
        </div>

        <form id="emergency-form" onsubmit="handleEmergencySubmit(event)">
            <!-- Existing patient panel -->
            <div id="emg-existing-panel">
                <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Select Patient *</label>
                <select name="patient_id" id="emergency-patient-select">
                    <option value="">-- Select Patient --</option>
                </select>
            </div>

            <!-- Walk-in patient panel -->
            <div id="emg-walkin-panel" style="display:none;">
                <div style="background:#fffbeb;border-radius:6px;padding:.6rem .9rem;margin-bottom:.75rem;font-size:.8rem;color:#92400e;border-left:3px solid #f59e0b;">
                    <i class="fas fa-info-circle"></i>
                    A temporary patient record will be created. Update full details after stabilisation.
                </div>
                <input type="text" id="emg-walkin-name" placeholder="Patient Name (or 'Unknown') *" style="margin-bottom:.5rem;width:100%;padding:.65rem 1rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.88rem;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.5rem;">
                    <select id="emg-walkin-gender" style="margin-bottom:0;">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                    <input type="text" id="emg-walkin-phone" placeholder="Phone (optional)" style="margin-bottom:0;">
                </div>
            </div>

            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Triage Level *</label>
            <select name="triage_level" required>
                <option value="Red">🔴 Red — Immediate (life-threatening)</option>
                <option value="Yellow">🟡 Yellow — Urgent (serious)</option>
                <option value="Green">🟢 Green — Non-Urgent (minor)</option>
            </select>

            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Assign to Room *</label>
            <select name="room_id" id="emergency-room-select" required>
                <option value="">-- Select Emergency Room --</option>
            </select>

            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#ef4444;">
                    <i class="fas fa-ambulance"></i> Register Emergency
                </button>
                <button type="button" class="btn-cancel" onclick="closeEmergencyModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT PATIENT MODAL -->
<div id="editPatientModal" class="modal">
    <div class="modal-box">
        <h2><i class="fas fa-user-edit" style="color:#007bff;margin-right:8px;"></i>Edit Patient</h2>
        <form id="editPatientForm">
            <input type="hidden" name="id" id="edit-patient-id">
            <input type="text" name="name" id="edit-patient-name" placeholder="Full Name *" required>
            <label style="font-size:.82rem;color:var(--gray);margin-top:.5rem;display:block;">Date of Birth</label>
            <input type="date" name="dob" id="edit-patient-dob">
            <label style="font-size:.82rem;color:var(--gray);margin-top:.5rem;display:block;">Gender</label>
            <select name="gender" id="edit-patient-gender">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <input type="text" name="phone" id="edit-patient-phone" placeholder="Phone (e.g. 0912345678)" style="margin-top:.5rem;"
                   pattern="^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$"
                   title="Ethiopian phone: 09XXXXXXXX, 07XXXXXXXX, or +251XXXXXXXXX"
                   maxlength="13">
            <input type="text" name="address" id="edit-patient-address" placeholder="Address" style="margin-top:.5rem;">
            <input type="text" name="blood_group" id="edit-patient-blood" placeholder="Blood Group (e.g. A+, O-)" style="margin-top:.5rem;">
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#007bff;"><i class="fas fa-save"></i> Save Changes</button>
                <button type="button" class="btn-cancel" onclick="closeModal('editPatientModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD PATIENT MODAL (receptionist only) -->
<div id="addPatientModal" class="modal">
    <div class="modal-box">
        <h2><i class="fas fa-user-plus" style="color:#E74C3C;margin-right:8px;"></i>Register New Patient</h2>
        <form id="addPatientForm">
            <input type="text" name="name" placeholder="Full Name *" required>
            <label style="font-size:.82rem;color:var(--gray);margin-top:.5rem;display:block;">Date of Birth</label>
            <input type="date" name="dob" id="add-patient-dob" style="margin-top:0;">
            <label style="font-size:.82rem;color:var(--gray);margin-top:.5rem;display:block;">Gender</label>
            <select name="gender" style="margin-top:0;">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <input type="text" name="phone" placeholder="Phone (e.g. 0912345678)" style="margin-top:.5rem;"
                   pattern="^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$"
                   title="Ethiopian phone: 09XXXXXXXX, 07XXXXXXXX, or +251XXXXXXXXX"
                   maxlength="13">
            <input type="text" name="address" placeholder="Address" style="margin-top:.5rem;">
            <input type="text" name="blood_group" placeholder="Blood Group (e.g. A+, O-)" style="margin-top:.5rem;">
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width"><i class="fas fa-save"></i> Register Patient</button>
                <button type="button" class="btn-cancel" onclick="closeModal('addPatientModal')">Cancel</button>
            </div>
        </form>
        <!-- Success card shown after registration -->
        <div id="add-patient-success" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:1.25rem;margin-top:1rem;text-align:center;">
            <div style="font-size:1.5rem;margin-bottom:.5rem;">✅</div>
            <div style="font-weight:700;color:#065f46;margin-bottom:.4rem;">Patient Registered!</div>
            <div style="font-size:.85rem;color:#374151;">Patient ID: <strong id="new-patient-id"></strong></div>
            <div style="font-size:.85rem;color:#374151;margin-top:.25rem;">Username: <strong id="new-patient-username"></strong></div>
            <div style="font-size:.85rem;color:#374151;margin-top:.25rem;">Temp Password: <strong id="new-patient-password" style="color:#E74C3C;"></strong></div>
            <div style="font-size:.75rem;color:#6b7280;margin-top:.5rem;">Give this slip to the patient to log in to their portal.</div>
            <button onclick="closeModal('addPatientModal')" class="btn-primary full-width" style="margin-top:1rem;">Done</button>
        </div>
    </div>
</div>

<!-- LAB REQUEST MODAL (doctor only) -->
<div id="labRequestModal" class="modal">
    <div class="modal-box" style="max-width:480px;">
        <h2><i class="fas fa-flask" style="color:#0f766e;margin-right:8px;"></i>Request Lab Test</h2>
        <div style="background:#f0fdf4;border-radius:6px;padding:.6rem .9rem;margin-bottom:.75rem;font-size:.82rem;color:#065f46;border-left:3px solid #0f766e;">
            <i class="fas fa-info-circle"></i>
            The lab technician will receive this request and process the test once billing is confirmed.
        </div>
        <form id="labRequestForm">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Patient *</label>
            <select name="patient_id" id="lab-patient-select" required>
                <option value="">-- Select Patient --</option>
            </select>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Test Name *</label>
            <input type="text" name="test_name" id="lab-test-name"
                placeholder="e.g. Complete Blood Count, Urinalysis, X-Ray..." required
                style="width:100%;box-sizing:border-box;">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Clinical Notes / Instructions</label>
            <textarea name="notes" id="lab-notes"
                placeholder="Any relevant clinical context, urgency, or special instructions for the lab technician..."
                style="height:100px;width:100%;box-sizing:border-box;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#0f766e;">
                    <i class="fas fa-paper-plane"></i> Send to Lab
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('labRequestModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/app.js"></script>
<script>
// ── Pending Appointment Requests (receptionist) ───────────────────────────────
let _pendingDoctors = [];

function loadPendingRequests() {
    const section = document.getElementById('pending-requests-section');
    const list    = document.getElementById('pending-requests-list');
    if (!section || !list) return;

    fetch('api/appointments/get_pending_requests.php')
        .then(r => r.json())
        .then(function(data) {
            if (data.status !== 'success') { list.innerHTML = '<div style="color:red;padding:1rem;">Error loading requests.</div>'; return; }

            _pendingDoctors = data.doctors || [];
            const requests  = data.requests || [];

            // Update badge
            const badge = document.getElementById('pending-count-badge');
            if (badge) badge.textContent = requests.length > 0 ? requests.length : '';

            // Show/hide section
            section.style.display = requests.length > 0 ? '' : 'none';

            if (!requests.length) { list.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:1.5rem;">No pending requests.</div>'; return; }

            list.innerHTML = '';
            requests.forEach(function(r) {
                const loadColor = r.day_load >= 10 ? '#ef4444' : r.day_load >= 5 ? '#f59e0b' : '#22c55e';
                list.innerHTML += `
                <div style="background:white;border-radius:8px;padding:.9rem 1rem;margin-bottom:.75rem;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:3px solid #f59e0b;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.5rem;">
                        <div>
                            <strong style="color:#1e293b;">${r.patient_name}</strong>
                            <span style="font-size:.78rem;color:#64748b;margin-left:8px;">${r.patient_phone || ''}</span>
                        </div>
                        <span style="background:${loadColor}20;color:${loadColor};padding:2px 9px;border-radius:20px;font-size:.75rem;font-weight:700;">
                            <i class="fas fa-calendar-day"></i> ${r.day_load} appt${r.day_load !== 1 ? 's' : ''} that day
                        </span>
                    </div>
                    <div style="font-size:.83rem;color:#374151;margin-top:.35rem;">
                        <i class="fas fa-clock" style="color:#f59e0b;margin-right:4px;"></i>
                        Preferred: <strong>${formatDate(r.appointment_date)}</strong>
                    </div>
                    <div style="font-size:.82rem;color:#64748b;margin-top:.2rem;">
                        <i class="fas fa-comment-alt" style="margin-right:4px;"></i>${r.reason || 'No reason given'}
                    </div>
                    <div style="display:flex;gap:.5rem;margin-top:.65rem;flex-wrap:wrap;">
                        <button onclick="openConfirmModal(${r.id},'${(r.patient_name||'').replace(/'/g,"\\'")}','${r.appointment_date}','${r.reason||''}')"
                            class="appt-btn appt-btn-complete">
                            <i class="fas fa-check-circle"></i> Confirm
                        </button>
                        <button onclick="openCancelModal(${r.id})"
                            class="appt-btn appt-btn-cancel">
                            <i class="fas fa-times-circle"></i> Decline
                        </button>
                    </div>
                </div>`;
            });
        })
        .catch(function() { list.innerHTML = '<div style="color:red;padding:1rem;">Network error.</div>'; });
}

function openConfirmModal(apptId, patientName, preferredDate, reason) {
    document.getElementById('confirm-appt-id').value = apptId;
    document.getElementById('confirm-patient-info').innerHTML =
        `<strong>${patientName}</strong><br>
         <span style="color:#64748b;">Preferred: ${formatDate(preferredDate)}</span><br>
         <span style="color:#64748b;">Reason: ${reason || '-'}</span>`;

    // Pre-fill with patient's preferred date
    const dt = new Date(preferredDate);
    const pad = n => String(n).padStart(2,'0');
    const local = dt.getFullYear() + '-' + pad(dt.getMonth()+1) + '-' + pad(dt.getDate())
                + 'T' + pad(dt.getHours()) + ':' + pad(dt.getMinutes());
    document.getElementById('confirm-final-date').value = local;

    // Set min date to now
    const now = new Date();
    document.getElementById('confirm-final-date').min =
        now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate())
        + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());

    // Always fetch doctors fresh — don't rely on _pendingDoctors cache
    const sel = document.getElementById('confirm-doctor-select');
    sel.innerHTML = '<option value="">Loading doctors...</option>';
    sel.disabled = true;

    fetch('api/users/get_doctors.php')
        .then(r => r.json())
        .then(function(data) {
            const doctors = data.doctors || [];
            sel.innerHTML = '<option value="">-- Select Doctor --</option>';
            if (doctors.length === 0) {
                sel.innerHTML = '<option value="">No active doctors found</option>';
            } else {
                doctors.forEach(function(d) {
                    sel.innerHTML += `<option value="${d.id}">${d.full_name}</option>`;
                });
            }
            sel.disabled = false;
            _pendingDoctors = doctors;
        })
        .catch(function() {
            sel.innerHTML = '<option value="">Error loading doctors</option>';
            sel.disabled = false;
        });

    openModal('confirmApptModal');
}

function openCancelModal(apptId) {
    document.getElementById('cancel-appt-id').value = apptId;
    document.getElementById('cancel-reason-text').value = '';
    openModal('cancelApptModal');
}

function openExtendModal(apptId) {
    document.getElementById('extend-appt-id').value = apptId;
    document.getElementById('extend-reason-text').value = '';
    document.getElementById('extend-new-date').value = '';
    const now = new Date();
    const pad = n => String(n).padStart(2,'0');
    document.getElementById('extend-new-date').min =
        now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate())
        + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
    openModal('extendApptModal');
}

document.addEventListener('DOMContentLoaded', function() {
    // Confirm appointment form
    const confirmForm = document.getElementById('confirmApptForm');
    if (confirmForm) {
        confirmForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Confirming...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/appointments/confirm_appointment.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('confirmApptModal');
                    showToast('Appointment confirmed and scheduled!', 'success');
                    loadPendingRequests();
                    loadAppointments();
                    loadUpcomingAppointments();
                } else {
                    showToast(data.message || 'Error confirming appointment.', 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-check"></i> Confirm & Schedule';
                btn.disabled = false;
            }
        });
    }

    // Cancel appointment form
    const cancelForm = document.getElementById('cancelApptForm');
    if (cancelForm) {
        cancelForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/appointments/cancel_appointment.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('cancelApptModal');
                    showToast('Appointment cancelled.', 'success');
                    loadPendingRequests();
                    loadAppointments();
                } else {
                    showToast(data.message || 'Error cancelling.', 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-times"></i> Confirm Cancellation';
                btn.disabled = false;
            }
        });
    }

    // Extend/reschedule form
    const extendForm = document.getElementById('extendApptForm');
    if (extendForm) {
        extendForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rescheduling...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/appointments/extend_appointment.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('extendApptModal');
                    showToast('Appointment rescheduled!', 'success');
                    loadAppointments();
                } else {
                    showToast(data.message || 'Error rescheduling.', 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-calendar-check"></i> Reschedule';
                btn.disabled = false;
            }
        });
    }
});
</script>
<script>
// Inline logout — works even if app.js fails to load
function logout() {
    fetch('api/auth/logout.php', { method: 'POST' })
        .then(function() { window.location.href = 'login.php'; })
        .catch(function() { window.location.href = 'login.php'; });
}

// Session already injected by PHP — no extra fetch needed
document.addEventListener('DOMContentLoaded', function () {
    applyRoleUI(window.SESSION.role, window.SESSION.username);
    initPage();

    // Add Patient form (receptionist)
    const addPatientForm = document.getElementById('addPatientForm');
    if (addPatientForm) {
        addPatientForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/patients/add_patient.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    addPatientForm.style.display = 'none';
                    document.getElementById('add-patient-success').style.display = 'block';
                    document.getElementById('new-patient-id').textContent = '#' + String(data.patient_id).padStart(5,'0');
                    document.getElementById('new-patient-username').textContent = data.username;
                    document.getElementById('new-patient-password').textContent = data.temp_password;
                    loadPatientTable();
                    loadRecentPatients();
                    loadStatCounts();
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-save"></i> Register Patient';
                btn.disabled = false;
            }
        });
    }

    // Reset add patient modal when closed
    document.getElementById('addPatientModal').addEventListener('click', function(e) {
        if (e.target === this) {
            addPatientForm.style.display = '';
            document.getElementById('add-patient-success').style.display = 'none';
            addPatientForm.reset();
        }
    });

    // URL messages
    const params = new URLSearchParams(window.location.search);
    const msg = document.getElementById('dash-msg');
    if (params.get('msg') === 'appointment_set') {
        msg.textContent = 'Appointment booked successfully.';
        msg.className = 'alert alert-success'; msg.style.display = 'block';
    } else if (params.get('error') === 'patient_not_found') {
        msg.textContent = 'Error: Patient not found.';
        msg.className = 'alert alert-danger'; msg.style.display = 'block';
    } else if (params.get('error') === 'unauthorized') {
        msg.textContent = 'Access denied. You do not have permission to view that page.';
        msg.className = 'alert alert-danger'; msg.style.display = 'block';
    }

    // Appointment form AJAX
    const apptForm = document.getElementById('appointmentForm');
    if (apptForm) {
        // Set min (today) and max (1 year from today) on the appointment date input
        (function() {
            const apptDateInput = document.getElementById('appt-date-input');
            if (!apptDateInput) return;
            const now     = new Date();
            const maxDate = new Date(now);
            maxDate.setFullYear(maxDate.getFullYear() + 1);
            // Format as YYYY-MM-DDTHH:MM for datetime-local
            const pad = n => String(n).padStart(2, '0');
            const toLocal = d => d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate())
                                 + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
            apptDateInput.min = toLocal(now);
            apptDateInput.max = toLocal(maxDate);
        })();

        apptForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/appointments/add_appointment.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('appointmentModal');
                    apptForm.reset();
                    showToast('Appointment booked!', 'success');
                    loadAppointments();
                    loadUpcomingAppointments();
                    loadStatCounts();
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-check"></i> Confirm Appointment';
                btn.disabled = false;
            }
        });
    }

    // Set max date on DOB fields to today (no future birthdays)
    (function() {
        const today = new Date().toISOString().split('T')[0];
        ['add-patient-dob', 'edit-patient-dob'].forEach(function(id) {
            const el = document.getElementById(id);
            if (el) el.max = today;
        });
    })();
});
</script>

<!-- CANCEL APPOINTMENT MODAL -->
<div id="cancelApptModal" class="modal">
    <div class="modal-box" style="max-width:420px;">
        <h2><i class="fas fa-times-circle" style="color:#ef4444;margin-right:8px;"></i>Cancel Appointment</h2>
        <form id="cancelApptForm">
            <input type="hidden" id="cancel-appt-id" name="id">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Reason for Cancellation *</label>
            <textarea name="cancel_reason" id="cancel-reason-text"
                placeholder="Explain why this appointment is being cancelled..."
                required style="height:90px;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#ef4444;">
                    <i class="fas fa-times"></i> Confirm Cancellation
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('cancelApptModal')">Go Back</button>
            </div>
        </form>
    </div>
</div>

<!-- RESCHEDULE APPOINTMENT MODAL -->
<div id="extendApptModal" class="modal">
    <div class="modal-box" style="max-width:420px;">
        <h2><i class="fas fa-calendar-alt" style="color:#f59e0b;margin-right:8px;"></i>Reschedule Appointment</h2>
        <form id="extendApptForm">
            <input type="hidden" id="extend-appt-id" name="id">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">New Date &amp; Time *</label>
            <input type="datetime-local" name="new_date" id="extend-new-date" required>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Reason for Rescheduling *</label>
            <textarea name="extend_reason" id="extend-reason-text"
                placeholder="Why is this appointment being rescheduled?"
                required style="height:80px;"></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#f59e0b;">
                    <i class="fas fa-calendar-check"></i> Reschedule
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('extendApptModal')">Go Back</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>

