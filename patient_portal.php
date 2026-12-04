<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['patient_id'])) {
    header("Location: login.php"); exit();
}
$patient_name = htmlspecialchars($_SESSION['patient_name'] ?? 'Patient');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Portal | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        if (window.location.protocol === 'file:') window.location.href = 'http://localhost/pms/patient_portal.php';
    </script>
    <style>
        /* ── Patient portal overrides ── */
        .portal-nav a.active { background: rgba(8,145,178,.15); color:#0891b2; border-radius:6px; }
        .portal-section { display:none; }
        .portal-section.active { display:block; }
        .id-card {
            background: linear-gradient(135deg,#0891b2,#0e7490);
            color:white; border-radius:14px; padding:1.5rem 2rem;
            display:flex; align-items:center; gap:1.5rem;
            max-width:420px; box-shadow:0 4px 20px rgba(8,145,178,.3);
        }
        .id-card .id-avatar {
            width:64px; height:64px; border-radius:50%;
            background:rgba(255,255,255,.2);
            display:flex; align-items:center; justify-content:center;
            font-size:1.8rem; flex-shrink:0;
        }
        .id-card .id-num {
            font-size:1.6rem; font-weight:700; letter-spacing:2px;
        }
        .id-card .id-label { font-size:.78rem; opacity:.8; text-transform:uppercase; letter-spacing:1px; }
        .complaint-card {
            background:white; border-radius:10px; padding:1.1rem 1.25rem;
            margin-bottom:.9rem; box-shadow:0 2px 6px rgba(0,0,0,.06);
            border-left:4px solid #0891b2;
        }
        .complaint-card.resolved  { border-left-color:#22c55e; }
        .complaint-card.closed    { border-left-color:#94a3b8; opacity:.75; }
        .complaint-card.in_review { border-left-color:#f59e0b; }
        .bill-row-paid   { color:#22c55e; font-weight:600; }
        .bill-row-pending { color:#f59e0b; font-weight:600; }
        .portal-tabs { display:flex; gap:.5rem; margin-bottom:1.5rem; flex-wrap:wrap; }
        .portal-tab {
            padding:.45rem 1.1rem; border:1px solid #e2e8f0; background:white;
            border-radius:6px; cursor:pointer; font-size:.85rem; color:#64748b;
            transition:all .2s; display:flex; align-items:center; gap:.4rem;
        }
        .portal-tab:hover { background:#f1f5f9; }
        .portal-tab.active { background:#0891b2; color:white; border-color:#0891b2; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="patient_portal.php" class="sidebar-logo">
                <div class="sidebar-logo-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="sidebar-logo-text">HealthCare <span>PMS</span></div>
            </a>
            <div id="role-badge" style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:600;margin-top:6px;background:#0891b2;color:white;">Patient</div>
        </div>
        <nav class="sidebar-nav portal-nav">
            <ul>
                <li><a href="#" onclick="showSection('profile'); return false;" id="tab-profile" class="active">
                    <i class="fas fa-id-card"></i> My Profile
                </a></li>
                <li><a href="#" onclick="showSection('appointments'); return false;" id="tab-appointments">
                    <i class="fas fa-calendar-check"></i> My Appointments
                </a></li>
                <li><a href="#" onclick="showSection('billing'); return false;" id="tab-billing">
                    <i class="fas fa-receipt"></i> My Payments
                </a></li>
                <li><a href="#" onclick="showSection('prescriptions'); return false;" id="tab-prescriptions">
                    <i class="fas fa-prescription-bottle-alt"></i> My Prescriptions
                </a></li>
                <li><a href="#" onclick="showSection('complaints'); return false;" id="tab-complaints">
                    <i class="fas fa-comment-alt"></i> My Complaints
                </a></li>
                <li><a href="#" onclick="showSection('account'); return false;" id="tab-account">
                    <i class="fas fa-user-cog"></i> Account Settings
                </a></li>
                <li><a href="#" onclick="logoutPatient(); return false;" class="logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a></li>
            </ul>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">
        <div class="top-header">
            <div>
                <span>Welcome, <strong id="welcome-name"><?= $patient_name ?></strong></span>
                <span style="margin-left:10px;font-size:.8rem;padding:3px 10px;border-radius:20px;background:#e0f9ff;color:#0891b2;">Patient Portal</span>
            </div>
        </div>

        <div id="portal-msg" style="display:none;" class="alert"></div>

        <!-- ── SECTION: PROFILE ── -->
        <div id="section-profile" class="portal-section active">
            <div class="portal-tabs">
                <button class="portal-tab active" onclick="showProfileTab('id')"><i class="fas fa-id-badge"></i> Patient ID</button>
                <button class="portal-tab" onclick="showProfileTab('edit')"><i class="fas fa-edit"></i> Update Profile</button>
            </div>

            <!-- Patient ID Card -->
            <div id="profile-id-tab">
                <div id="id-card-container" style="margin-bottom:1.5rem;">
                    <div style="text-align:center;color:#94a3b8;padding:2rem;">Loading...</div>
                </div>
                <div id="profile-details" class="recent-table-container" style="max-width:500px;"></div>
            </div>

            <!-- Edit Profile -->
            <div id="profile-edit-tab" style="display:none;">
                <div class="recent-table-container" style="max-width:480px;">
                    <h3 style="margin-bottom:1rem;color:#1e293b;"><i class="fas fa-edit" style="color:#0891b2;margin-right:6px;"></i>Update Contact Info</h3>
                    <p style="font-size:.85rem;color:#64748b;margin-bottom:1rem;">You can update your phone number and address. For other changes, contact reception.</p>
                    <form id="profileForm">
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Phone Number</label>
                        <input type="text" name="phone" id="edit-phone" placeholder="e.g. 0912345678 or +251912345678"
                               pattern="^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$"
                               title="Ethiopian phone: 09XXXXXXXX, 07XXXXXXXX, or +251XXXXXXXXX"
                               maxlength="13">
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Address</label>
                        <textarea name="address" id="edit-address" placeholder="Your current address..." style="height:90px;"></textarea>
                        <div style="margin-top:1rem;">
                            <button type="submit" class="btn-primary" style="background:#0891b2;padding:.55rem 1.5rem;">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ── SECTION: APPOINTMENTS ── -->
        <div id="section-appointments" class="portal-section">
            <div class="recent-table-container">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-calendar-alt" style="color:#10b981;margin-right:6px;"></i>My Appointments
                    </h2>
                    <button onclick="loadAppointments()" style="background:none;border:none;color:#10b981;cursor:pointer;font-size:.82rem;">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>

                <!-- Request Appointment Form -->
                <div style="background:#f0fdf4;border-radius:10px;padding:1.1rem 1.25rem;margin-bottom:1.25rem;border:1px solid #bbf7d0;">
                    <h4 style="margin:0 0 .6rem;color:#065f46;font-size:.95rem;">
                        <i class="fas fa-calendar-plus" style="margin-right:6px;"></i>Request an Appointment
                    </h4>
                    <p style="font-size:.82rem;color:#374151;margin-bottom:.75rem;">
                        Choose your preferred date and time. Reception will review and confirm it.
                    </p>
                    <form id="requestApptForm">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem;">
                            <div>
                                <label style="font-size:.8rem;color:#374151;display:block;margin-bottom:3px;">Preferred Date & Time *</label>
                                <input type="datetime-local" name="preferred_date" id="req-appt-date" required
                                       style="width:100%;box-sizing:border-box;">
                            </div>
                            <div>
                                <label style="font-size:.8rem;color:#374151;display:block;margin-bottom:3px;">Reason for Visit *</label>
                                <input type="text" name="reason" id="req-appt-reason" placeholder="e.g. Follow-up, Checkup..." required
                                       style="width:100%;box-sizing:border-box;">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary" style="background:#10b981;padding:.5rem 1.25rem;font-size:.85rem;">
                            <i class="fas fa-paper-plane"></i> Submit Request
                        </button>
                    </form>
                </div>

                <!-- Appointments List -->
                <div id="appointments-list">
                    <div style="text-align:center;color:#94a3b8;padding:2rem;">Loading...</div>
                </div>
            </div>
        </div>

        <!-- Cancel Appointment Modal -->
        <div id="cancelApptModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.4);display:none;align-items:center;justify-content:center;">
            <div style="background:white;border-radius:12px;padding:1.5rem;max-width:420px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,.2);">
                <h3 style="margin:0 0 .5rem;color:#1e293b;"><i class="fas fa-times-circle" style="color:#ef4444;margin-right:6px;"></i>Cancel Appointment</h3>
                <p style="font-size:.85rem;color:#64748b;margin-bottom:1rem;">Please provide a reason for cancellation.</p>
                <form id="cancelApptForm">
                    <input type="hidden" id="cancel-appt-id" name="id">
                    <textarea name="cancel_reason" id="cancel-reason-text" placeholder="Reason for cancellation..." required
                              style="height:90px;width:100%;box-sizing:border-box;"></textarea>
                    <div style="display:flex;gap:.75rem;margin-top:1rem;">
                        <button type="submit" class="btn-primary" style="background:#ef4444;flex:1;">
                            <i class="fas fa-times"></i> Confirm Cancel
                        </button>
                        <button type="button" onclick="closeCancelModal()"
                                style="flex:1;padding:.55rem;border:1px solid #e2e8f0;border-radius:6px;background:white;cursor:pointer;font-size:.88rem;">
                            Go Back
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Extend/Reschedule Appointment Modal -->
        <div id="extendApptModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.4);align-items:center;justify-content:center;">
            <div style="background:white;border-radius:12px;padding:1.5rem;max-width:420px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,.2);">
                <h3 style="margin:0 0 .5rem;color:#1e293b;"><i class="fas fa-calendar-alt" style="color:#f59e0b;margin-right:6px;"></i>Reschedule Appointment</h3>
                <p style="font-size:.85rem;color:#64748b;margin-bottom:1rem;">Choose a new date/time and explain why you need to reschedule.</p>
                <form id="extendApptForm">
                    <input type="hidden" id="extend-appt-id" name="id">
                    <label style="font-size:.82rem;color:#374151;display:block;margin-bottom:4px;">New Date & Time *</label>
                    <input type="datetime-local" name="new_date" id="extend-new-date" required style="margin-bottom:.75rem;">
                    <label style="font-size:.82rem;color:#374151;display:block;margin-bottom:4px;">Reason for Rescheduling *</label>
                    <textarea name="extend_reason" id="extend-reason-text" placeholder="Why do you need to reschedule?" required
                              style="height:80px;width:100%;box-sizing:border-box;"></textarea>
                    <div style="display:flex;gap:.75rem;margin-top:1rem;">
                        <button type="submit" class="btn-primary" style="background:#f59e0b;flex:1;">
                            <i class="fas fa-calendar-check"></i> Reschedule
                        </button>
                        <button type="button" onclick="closeExtendModal()"
                                style="flex:1;padding:.55rem;border:1px solid #e2e8f0;border-radius:6px;background:white;cursor:pointer;font-size:.88rem;">
                            Go Back
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ── SECTION: BILLING ── -->
        <div id="section-billing" class="portal-section">
            <div class="recent-table-container">
                <div class="section-header">
                    <h2><i class="fas fa-receipt" style="color:#22c55e;margin-right:6px;"></i>My Payment History</h2>
                    <span id="billing-summary" style="font-size:.82rem;color:#64748b;"></span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr><th>Invoice</th><th>Description</th><th>Amount (ETB)</th><th>Status</th><th>Date</th><th>Paid On</th></tr>
                    </thead>
                    <tbody id="billing-table-body">
                        <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── SECTION: PRESCRIPTIONS ── -->
        <div id="section-prescriptions" class="portal-section">
            <div class="recent-table-container">
                <div class="section-header">
                    <h2><i class="fas fa-prescription-bottle-alt" style="color:#7c3aed;margin-right:6px;"></i>My Prescriptions</h2>
                    <button onclick="loadPrescriptions()" style="background:none;border:none;color:#7c3aed;cursor:pointer;font-size:.82rem;">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div style="background:#f5f3ff;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#5b21b6;border-left:3px solid #7c3aed;">
                    <i class="fas fa-info-circle"></i>
                    These are prescriptions written by your doctor. Collect your medicines from the pharmacy after your invoice is marked as paid.
                </div>
                <div id="prescriptions-list">
                    <div style="text-align:center;color:#94a3b8;padding:2rem;">Loading...</div>
                </div>
            </div>
        </div>

        <!-- ── SECTION: COMPLAINTS ── -->
        <div id="section-complaints" class="portal-section">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Submit Complaint -->
                <div class="recent-table-container">
                    <h3 style="margin-bottom:1rem;color:#1e293b;"><i class="fas fa-paper-plane" style="color:#0891b2;margin-right:6px;"></i>Submit a Complaint</h3>
                    <form id="complaintForm">
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Subject *</label>
                        <input type="text" name="subject" id="complaint-subject" placeholder="Brief subject..." maxlength="200" required>
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Message *</label>
                        <textarea name="message" id="complaint-message" placeholder="Describe your complaint in detail..." style="height:130px;" required></textarea>
                        <div style="margin-top:1rem;">
                            <button type="submit" class="btn-primary" style="background:#0891b2;padding:.55rem 1.5rem;">
                                <i class="fas fa-paper-plane"></i> Submit Complaint
                            </button>
                        </div>
                    </form>
                </div>

                <!-- My Complaints List -->
                <div class="recent-table-container">
                    <div class="section-header">
                        <h3 style="color:#1e293b;"><i class="fas fa-list-alt" style="color:#0891b2;margin-right:6px;"></i>My Complaints</h3>
                        <button onclick="loadComplaints()" style="background:none;border:none;color:#0891b2;cursor:pointer;font-size:.82rem;">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    <div id="complaints-list">
                        <div style="text-align:center;color:#94a3b8;padding:2rem;">Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── SECTION: ACCOUNT SETTINGS ── -->
        <div id="section-account" class="portal-section">
            <div style="max-width:520px;">
                <div class="recent-table-container">
                    <h3 style="margin-bottom:.25rem;color:#1e293b;">
                        <i class="fas fa-user-cog" style="color:#0891b2;margin-right:6px;"></i>Account Settings
                    </h3>
                    <p style="font-size:.84rem;color:#64748b;margin-bottom:1.5rem;">
                        Change your username, email, or password. Your current password is required to confirm any change.
                    </p>

                    <div id="account-msg" style="display:none;" class="msg"></div>

                    <form id="accountForm" onsubmit="saveAccountSettings(event)">

                        <div style="background:#f8fafc;border-radius:8px;padding:.9rem 1rem;margin-bottom:1.25rem;border:1px solid #e2e8f0;">
                            <div style="font-size:.78rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:.3rem;">Current Login</div>
                            <div style="font-size:.95rem;color:#1e293b;font-weight:600;" id="current-username-display">—</div>
                        </div>

                        <!-- New Username -->
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">
                            New Username <span style="color:#94a3b8;font-weight:400;">(leave blank to keep current)</span>
                        </label>
                        <input type="text" name="new_username" id="new-username"
                               placeholder="e.g. john_doe" autocomplete="off"
                               style="margin-bottom:.9rem;">

                        <!-- New Email -->
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">
                            Email Address <span style="color:#94a3b8;font-weight:400;">(used for password reset — leave blank to keep current)</span>
                        </label>
                        <input type="email" name="new_email" id="new-email"
                               placeholder="e.g. yourname@email.com" autocomplete="off"
                               style="margin-bottom:.9rem;">

                        <hr style="border:none;border-top:1px solid #e2e8f0;margin:.25rem 0 1rem;">

                        <!-- New Password -->
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">
                            New Password <span style="color:#94a3b8;font-weight:400;">(leave blank to keep current)</span>
                        </label>
                        <input type="password" name="new_password" id="new-password-acc"
                               placeholder="Min 6 characters" autocomplete="new-password"
                               style="margin-bottom:.75rem;">

                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm-password-acc"
                               placeholder="Repeat new password" autocomplete="new-password"
                               style="margin-bottom:1.25rem;">

                        <hr style="border:none;border-top:1px solid #e2e8f0;margin:.25rem 0 1rem;">

                        <!-- Current Password (always required) -->
                        <label style="font-size:.82rem;color:#1e293b;font-weight:600;display:block;margin-bottom:4px;">
                            <i class="fas fa-lock" style="color:#0891b2;margin-right:4px;"></i>Current Password <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="password" name="current_password" id="current-password-acc"
                               placeholder="Required to save any changes" required autocomplete="current-password"
                               style="margin-bottom:1.25rem;">

                        <button type="submit" class="btn-primary" id="account-save-btn"
                                style="background:#0891b2;padding:.6rem 1.75rem;">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
// ── Navigation ───────────────────────────────────────────────────────────────
function showSection(name) {
    document.querySelectorAll('.portal-section').forEach(function(s) { s.classList.remove('active'); });
    document.querySelectorAll('.portal-nav a').forEach(function(a) { a.classList.remove('active'); });
    document.getElementById('section-' + name).classList.add('active');
    document.getElementById('tab-' + name).classList.add('active');
}

function showProfileTab(tab) {
    document.getElementById('profile-id-tab').style.display  = tab === 'id'   ? '' : 'none';
    document.getElementById('profile-edit-tab').style.display = tab === 'edit' ? '' : 'none';
    document.querySelectorAll('.portal-tab').forEach(function(b, i) {
        b.classList.toggle('active', (tab === 'id' && i === 0) || (tab === 'edit' && i === 1));
    });
}

// ── Logout ───────────────────────────────────────────────────────────────────
function logoutPatient() {
    fetch('api/auth/logout.php', { method: 'POST' })
        .then(function() { window.location.href = 'login.php'; })
        .catch(function() { window.location.href = 'login.php'; });
}

// ── Toast ────────────────────────────────────────────────────────────────────
function showToast(msg, type) {
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = `position:fixed;bottom:20px;right:20px;z-index:99999;padding:12px 20px;border-radius:8px;font-size:.9rem;font-weight:500;box-shadow:0 4px 15px rgba(0,0,0,.2);background:${type==='success'?'#22c55e':'#ef4444'};color:white;`;
    document.body.appendChild(t);
    setTimeout(function() { t.remove(); }, 3500);
}

function formatDate(d) {
    if (!d) return '-';
    return new Date(d).toLocaleDateString();
}

// ── Profile ──────────────────────────────────────────────────────────────────
function loadProfile() {
    fetch('api/patients/get_patient_profile.php')
        .then(r => r.json())
        .then(function(res) {
            if (res.status !== 'success') { showToast('Error loading profile', 'error'); return; }
            const p = res.data;

            // ID Card
            document.getElementById('id-card-container').innerHTML = `
                <div class="id-card">
                    <div class="id-avatar"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="id-label">Patient ID</div>
                        <div class="id-num">#${String(p.id).padStart(5,'0')}</div>
                        <div style="margin-top:.4rem;font-size:.95rem;font-weight:600;">${p.name}</div>
                        <div style="font-size:.8rem;opacity:.85;margin-top:2px;">${p.username || ''}</div>
                    </div>
                </div>`;

            // Profile details
            document.getElementById('profile-details').innerHTML = `
                <table class="data-table" style="margin-top:0;">
                    <tbody>
                        <tr><td style="color:#64748b;width:140px;">Full Name</td><td><strong>${p.name}</strong></td></tr>
                        <tr><td style="color:#64748b;">Date of Birth</td><td>${p.dob || '-'}</td></tr>
                        <tr><td style="color:#64748b;">Gender</td><td>${p.gender || '-'}</td></tr>
                        <tr><td style="color:#64748b;">Blood Group</td><td>${p.blood_group || '-'}</td></tr>
                        <tr><td style="color:#64748b;">Phone</td><td>${p.phone || '-'}</td></tr>
                        <tr><td style="color:#64748b;">Address</td><td>${p.address || '-'}</td></tr>
                        <tr><td style="color:#64748b;">Status</td><td><span style="text-transform:capitalize;">${p.status || '-'}</span></td></tr>
                    </tbody>
                </table>`;

            // Pre-fill edit form
            document.getElementById('edit-phone').value   = p.phone   || '';
            document.getElementById('edit-address').value = p.address || '';

            // Show current username in account settings tab
            const usernameDisplay = document.getElementById('current-username-display');
            if (usernameDisplay) usernameDisplay.textContent = p.username || '—';
        })
        .catch(function() { showToast('Network error loading profile.', 'error'); });
}

document.getElementById('profileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled = true;
    try {
        const res  = await fetch('api/patients/update_patient_profile.php', { method:'POST', body:new FormData(this) });
        const data = await res.json();
        if (data.status === 'success') {
            showToast('Profile updated!', 'success');
            loadProfile();
            showProfileTab('id');
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        btn.disabled = false;
    }
});

// ── Billing ──────────────────────────────────────────────────────────────────
function loadBilling() {
    fetch('api/patients/get_patient_billing.php')
        .then(r => r.json())
        .then(function(data) {
            const tbody = document.getElementById('billing-table-body');
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">No invoices found.</td></tr>';
                document.getElementById('billing-summary').textContent = '';
                return;
            }
            const totalPaid = data.filter(function(b){ return b.status==='paid'; })
                                  .reduce(function(s,b){ return s + parseFloat(b.amount); }, 0);
            document.getElementById('billing-summary').textContent =
                'Total paid: ETB ' + totalPaid.toFixed(2);

            tbody.innerHTML = '';
            data.forEach(function(b) {
                const isPaid = b.status === 'paid';
                const color  = isPaid ? '#22c55e' : b.status === 'cancelled' ? '#94a3b8' : '#f59e0b';
                tbody.innerHTML += `<tr>
                    <td><strong>#INV-${b.id}</strong></td>
                    <td>${b.description || '-'}</td>
                    <td><strong>ETB ${parseFloat(b.amount).toFixed(2)}</strong></td>
                    <td><span style="background:${color}20;color:${color};padding:2px 8px;border-radius:20px;font-size:.78rem;font-weight:600;">${b.status}</span></td>
                    <td>${formatDate(b.created_at)}</td>
                    <td>${isPaid ? formatDate(b.paid_at) : '-'}</td>
                </tr>`;
            });
        })
        .catch(function() {
            document.getElementById('billing-table-body').innerHTML =
                '<tr><td colspan="6" style="text-align:center;color:red;">Error loading payments.</td></tr>';
        });
}

// ── Prescriptions ─────────────────────────────────────────────────────────────
function loadPrescriptions() {
    fetch('api/prescriptions/get_patient_prescriptions.php')
        .then(r => r.json())
        .then(function(data) {
            const container = document.getElementById('prescriptions-list');
            if (!Array.isArray(data) || !data.length) {
                container.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:2rem;">No prescriptions yet.</div>';
                return;
            }
            const statusColors = { pending:'#f59e0b', dispensed:'#22c55e', cancelled:'#94a3b8' };
            const statusLabels = { pending:'Pending', dispensed:'Dispensed', cancelled:'Cancelled' };
            container.innerHTML = '';
            data.forEach(function(rx) {
                const sc = statusColors[rx.status] || '#f59e0b';
                const sl = statusLabels[rx.status] || rx.status;
                const items = (rx.items || []).map(function(i) {
                    return `<tr>
                        <td><strong>${i.medicine_name}</strong></td>
                        <td>${i.dosage || '-'}</td>
                        <td>${i.frequency || '-'}</td>
                        <td>${i.duration || '-'}</td>
                        <td>${i.quantity}</td>
                    </tr>`;
                }).join('');

                container.innerHTML += `
                <div style="background:white;border-radius:10px;padding:1.1rem 1.25rem;margin-bottom:1rem;
                            box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid ${sc};">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.6rem;">
                        <div>
                            <strong style="color:#1e293b;">Prescription #${rx.id}</strong>
                            <div style="font-size:.8rem;color:#64748b;margin-top:2px;">
                                Dr. ${rx.doctor_name || 'N/A'} &nbsp;·&nbsp; ${formatDate(rx.created_at)}
                                ${rx.dispensed_at ? `&nbsp;·&nbsp; Dispensed: ${formatDate(rx.dispensed_at)}` : ''}
                            </div>
                            ${rx.notes ? `<div style="font-size:.82rem;color:#64748b;margin-top:4px;font-style:italic;">"${rx.notes}"</div>` : ''}
                        </div>
                        <span style="background:${sc}20;color:${sc};padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;white-space:nowrap;margin-left:.5rem;">${sl}</span>
                    </div>
                    ${items ? `
                    <table class="data-table" style="margin-top:.5rem;font-size:.82rem;">
                        <thead><tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Qty</th></tr></thead>
                        <tbody>${items}</tbody>
                    </table>` : '<div style="font-size:.82rem;color:#94a3b8;">No medicines listed.</div>'}
                    ${rx.status === 'pending' ? `
                    <div style="margin-top:.6rem;background:#fef3c7;border-radius:6px;padding:.5rem .75rem;font-size:.8rem;color:#92400e;">
                        <i class="fas fa-clock"></i> Awaiting payment confirmation before pharmacy can dispense.
                    </div>` : ''}
                </div>`;
            });
        })
        .catch(function() {
            document.getElementById('prescriptions-list').innerHTML =
                '<div style="color:red;padding:1rem;">Error loading prescriptions.</div>';
        });
}

// ── Complaints ───────────────────────────────────────────────────────────────
function loadComplaints() {
    fetch('api/complaints/get_complaints.php')
        .then(r => r.json())
        .then(function(data) {
            const container = document.getElementById('complaints-list');
            if (!Array.isArray(data) || !data.length) {
                container.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:2rem;">No complaints submitted yet.</div>';
                return;
            }
            const statusColors = { open:'#3b82f6', in_review:'#f59e0b', resolved:'#22c55e', closed:'#94a3b8' };
            const statusLabels = { open:'Open', in_review:'In Review', resolved:'Resolved', closed:'Closed' };
            container.innerHTML = '';
            data.forEach(function(c) {
                const sc = statusColors[c.status] || '#3b82f6';
                const sl = statusLabels[c.status] || c.status;
                container.innerHTML += `
                <div class="complaint-card ${c.status}">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.4rem;">
                        <strong style="color:#1e293b;font-size:.95rem;">${c.subject}</strong>
                        <span style="background:${sc}20;color:${sc};padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;white-space:nowrap;margin-left:.5rem;">${sl}</span>
                    </div>
                    <p style="font-size:.83rem;color:#64748b;margin-bottom:.4rem;">${c.message}</p>
                    <div style="font-size:.75rem;color:#94a3b8;">Submitted: ${formatDate(c.created_at)}</div>
                    ${c.admin_reply ? `
                    <div style="margin-top:.6rem;background:#f0fdf4;border-radius:6px;padding:.6rem .8rem;border-left:3px solid #22c55e;">
                        <div style="font-size:.75rem;font-weight:600;color:#065f46;margin-bottom:2px;"><i class="fas fa-reply"></i> Admin Reply</div>
                        <div style="font-size:.83rem;color:#1e293b;">${c.admin_reply}</div>
                        <div style="font-size:.72rem;color:#94a3b8;margin-top:2px;">${formatDate(c.replied_at)}</div>
                    </div>` : ''}
                </div>`;
            });
        })
        .catch(function() {
            document.getElementById('complaints-list').innerHTML =
                '<div style="color:red;padding:1rem;">Error loading complaints.</div>';
        });
}

document.getElementById('complaintForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    btn.disabled = true;
    try {
        const res  = await fetch('api/complaints/add_complaint.php', { method:'POST', body:new FormData(this) });
        const data = await res.json();
        if (data.status === 'success') {
            showToast(data.message, 'success');
            this.reset();
            loadComplaints();
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Complaint';
        btn.disabled = false;
    }
});

// ── Appointments ─────────────────────────────────────────────────────────────
function loadAppointments() {
    fetch('api/appointments/get_patient_appointments.php')
        .then(r => r.json())
        .then(function(data) {
            const container = document.getElementById('appointments-list');
            if (!Array.isArray(data) || !data.length) {
                container.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:2rem;">No appointments yet. Use the form above to request one.</div>';
                return;
            }
            const statusColors = {
                pending:'#f59e0b', scheduled:'#3b82f6',
                completed:'#22c55e', cancelled:'#94a3b8'
            };
            const statusLabels = {
                pending:'Pending Confirmation', scheduled:'Scheduled',
                completed:'Completed', cancelled:'Cancelled'
            };
            container.innerHTML = '';
            data.forEach(function(a) {
                const sc = statusColors[a.status] || '#94a3b8';
                const sl = statusLabels[a.status] || a.status;
                const canAct = (a.status === 'pending' || a.status === 'scheduled');

                // 6-hour cutoff check — disable actions if within 6 hours of appointment
                const apptMs    = new Date(a.appointment_date).getTime();
                const cutoffMs  = apptMs - (6 * 60 * 60 * 1000);
                const withinCutoff = Date.now() >= cutoffMs;

                // Cancel/extend buttons — only for active appointments outside the 6h window
                let actionBtns = '';
                if (canAct && !withinCutoff) {
                    actionBtns = `
                    <div style="display:flex;gap:.5rem;margin-top:.6rem;flex-wrap:wrap;">
                        <button onclick="openExtendModal(${a.id})" class="appt-btn appt-btn-reschedule">
                            <i class="fas fa-calendar-alt"></i> Reschedule
                        </button>
                        <button onclick="openCancelModal(${a.id})" class="appt-btn appt-btn-cancel">
                            <i class="fas fa-times-circle"></i> Cancel
                        </button>
                    </div>`;
                } else if (canAct && withinCutoff) {
                    actionBtns = `
                    <div style="margin-top:.5rem;"><span class="appt-locked-badge">
                        <i class="fas fa-lock"></i> Locked — within 6 hours of appointment time.
                    </span></div>`;
                }

                // Show cancel/extend reason if present
                let reasonNote = '';
                if (a.status === 'cancelled' && a.cancel_reason) {
                    reasonNote = `<div style="margin-top:.4rem;font-size:.78rem;color:#94a3b8;font-style:italic;">
                        <i class="fas fa-info-circle"></i> Cancelled: ${a.cancel_reason}</div>`;
                }
                if (a.extend_reason) {
                    reasonNote += `<div style="margin-top:.4rem;font-size:.78rem;color:#64748b;font-style:italic;">
                        <i class="fas fa-history"></i> Rescheduled: ${a.extend_reason}</div>`;
                }

                // Pending info note
                let pendingNote = '';
                if (a.status === 'pending') {
                    pendingNote = `<div style="margin-top:.4rem;background:#fef3c7;border-radius:5px;padding:.35rem .6rem;font-size:.78rem;color:#92400e;">
                        <i class="fas fa-clock"></i> Waiting for reception to confirm your preferred time.
                    </div>`;
                }

                container.innerHTML += `
                <div style="background:#f8fafc;border-radius:8px;padding:.9rem;margin-bottom:.75rem;border-left:3px solid ${sc};">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.3rem;">
                        <strong style="color:#1e293b;">${formatDateTime(a.appointment_date)}</strong>
                        <span style="background:${sc}20;color:${sc};padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;white-space:nowrap;margin-left:.5rem;">${sl}</span>
                    </div>
                    <div style="font-size:.83rem;color:#64748b;">
                        ${a.reason || 'No reason specified'}
                        ${a.doctor_name ? `<span style="margin-left:8px;color:#94a3b8;">· Dr. ${a.doctor_name}</span>` : ''}
                    </div>
                    ${pendingNote}
                    ${reasonNote}
                    ${actionBtns}
                </div>`;
            });
        })
        .catch(function() {
            document.getElementById('appointments-list').innerHTML =
                '<div style="color:red;padding:1rem;">Error loading appointments.</div>';
        });
}

// ── Request Appointment ───────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    // Set min date to now on request form
    const reqDate = document.getElementById('req-appt-date');
    if (reqDate) {
        const now = new Date();
        const pad = n => String(n).padStart(2,'0');
        reqDate.min = now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate())
                    + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
    }

    const reqForm = document.getElementById('requestApptForm');
    if (reqForm) {
        reqForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/appointments/request_appointment.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    this.reset();
                    loadAppointments();
                } else {
                    showToast(data.message, 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Request';
                btn.disabled = false;
            }
        });
    }

    // Cancel form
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
                    showToast('Appointment cancelled.', 'success');
                    closeCancelModal();
                    loadAppointments();
                } else {
                    showToast(data.message, 'error');
                }
            } catch(err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-times"></i> Confirm Cancel';
                btn.disabled = false;
            }
        });
    }

    // Extend form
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
                    showToast('Appointment rescheduled!', 'success');
                    closeExtendModal();
                    loadAppointments();
                } else {
                    showToast(data.message, 'error');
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

function openCancelModal(apptId) {
    document.getElementById('cancel-appt-id').value = apptId;
    document.getElementById('cancel-reason-text').value = '';
    const m = document.getElementById('cancelApptModal');
    m.style.display = 'flex';
}
function closeCancelModal() {
    document.getElementById('cancelApptModal').style.display = 'none';
}

function openExtendModal(apptId) {
    document.getElementById('extend-appt-id').value = apptId;
    document.getElementById('extend-reason-text').value = '';
    document.getElementById('extend-new-date').value = '';
    // Set min date
    const now = new Date();
    const pad = n => String(n).padStart(2,'0');
    document.getElementById('extend-new-date').min =
        now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate())
        + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
    const m = document.getElementById('extendApptModal');
    m.style.display = 'flex';
}
function closeExtendModal() {
    document.getElementById('extendApptModal').style.display = 'none';
}

function formatDateTime(d) {
    if (!d) return '-';
    return new Date(d).toLocaleDateString() + ' ' +
           new Date(d).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
}

// ── Account Settings ─────────────────────────────────────────────────────────
async function saveAccountSettings(e) {
    e.preventDefault();
    const msg = document.getElementById('account-msg');
    const btn = document.getElementById('account-save-btn');
    msg.style.display = 'none';

    const newPwd  = document.getElementById('new-password-acc').value;
    const confPwd = document.getElementById('confirm-password-acc').value;

    if (newPwd && newPwd !== confPwd) {
        msg.className = 'msg msg-error';
        msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> New passwords do not match.';
        msg.style.display = 'block';
        return;
    }

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled  = true;

    try {
        const res  = await fetch('api/auth/update_patient_credentials.php', {
            method: 'POST',
            body: new FormData(e.target)
        });
        const data = await res.json();

        if (data.status === 'success') {
            msg.className = 'msg msg-success';
            msg.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
            msg.style.display = 'block';
            // Update the displayed username
            if (document.getElementById('current-username-display')) {
                document.getElementById('current-username-display').textContent = data.username;
            }
            // Clear sensitive fields
            document.getElementById('new-password-acc').value    = '';
            document.getElementById('confirm-password-acc').value = '';
            document.getElementById('current-password-acc').value = '';
            document.getElementById('new-username').value         = '';
            document.getElementById('new-email').value            = '';
        } else {
            msg.className = 'msg msg-error';
            msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
            msg.style.display = 'block';
        }
    } catch(err) {
        msg.className = 'msg msg-error';
        msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
        msg.style.display = 'block';
    } finally {
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        btn.disabled  = false;
    }
}

// ── Init ─────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    loadProfile();
    loadAppointments();
    loadBilling();
    loadPrescriptions();
    loadComplaints();
});
</script>
</body>
</html>
