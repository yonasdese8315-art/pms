<?php
require_once 'config/auth.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php?error=unauthorized');
    exit();
}
$userId   = (int)($_SESSION['user_id'] ?? 0);
$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        if (window.location.protocol === 'file:') window.location.href = 'http://localhost/pms/admin.php';
        window.SESSION = { userId: <?= $userId ?>, username: "<?= $username ?>", role: "admin" };
    </script>
    <style>
        .admin-section { display:none; }
        .admin-section.active { display:block; }
        .stat-grid-admin { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem; }
        .stat-card-admin { background:white; border-radius:10px; padding:1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 2px 6px rgba(0,0,0,.06); cursor:pointer; transition:transform .15s; border-left:4px solid #e2e8f0; }
        .stat-card-admin:hover { transform:translateY(-2px); box-shadow:0 4px 14px rgba(0,0,0,.1); }
        .stat-card-admin i { font-size:1.6rem; }
        .stat-card-admin h3 { font-size:1.6rem; font-weight:700; color:#1e293b; margin:0; }
        .stat-card-admin p { font-size:.78rem; color:#64748b; margin:0; }
        .form-error { color:#ef4444; font-size:.82rem; margin-top:.3rem; }
        .badge-count { display:inline-block; background:#ef4444; color:white; border-radius:20px; padding:1px 8px; font-size:.72rem; font-weight:700; margin-left:6px; }
        .status-active   { background:#d1fae520; color:#065f46; padding:2px 8px; border-radius:20px; font-size:.75rem; font-weight:600; }
        .status-inactive { background:#fee2e220; color:#991b1b; padding:2px 8px; border-radius:20px; font-size:.75rem; font-weight:600; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="admin.php" class="sidebar-logo">
                <div class="sidebar-logo-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="sidebar-logo-text">HealthCare <span>PMS</span></div>
            </a>
            <div style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:600;margin-top:6px;background:#7c3aed;color:white;">Administrator</div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="#" onclick="showSection('overview');return false;" id="nav-overview" class="active">
                    <i class="fas fa-chart-pie"></i> Overview
                </a></li>
                <li><a href="#" onclick="showSection('staff');return false;" id="nav-staff">
                    <i class="fas fa-users-cog"></i> Staff Management
                </a></li>
                <li><a href="#" onclick="showSection('complaints');return false;" id="nav-complaints">
                    <i class="fas fa-envelope-open-text"></i> Complaints Inbox
                    <span class="badge-count" id="complaints-badge" style="display:none;">0</span>
                </a></li>
                <li><a href="users.html">
                    <i class="fas fa-id-card"></i> User Accounts
                </a></li>
                <li><a href="dashboard.php">
                    <i class="fas fa-home"></i> Main Dashboard
                </a></li>
                <li><a href="#" onclick="doLogout();return false;" class="logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div>
                <span>Admin Panel | <strong><?= $username ?></strong></span>
                <span style="margin-left:10px;font-size:.8rem;padding:3px 10px;border-radius:20px;background:#ede9fe;color:#7c3aed;">Administrator</span>
            </div>
            <button onclick="loadOverview()" style="background:none;border:1px solid #e2e8f0;padding:.4rem .9rem;border-radius:6px;cursor:pointer;font-size:.82rem;color:#64748b;">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>

        <!-- ── OVERVIEW SECTION ── -->
        <div id="section-overview" class="admin-section active">

            <div id="overview-error" style="display:none;" class="alert alert-danger"></div>

            <div class="stat-grid-admin" id="stat-grid">
                <div class="stat-card-admin" onclick="showSection('overview')" style="border-left-color:#3b82f6;">
                    <i class="fas fa-users" style="color:#3b82f6;"></i>
                    <div><h3 id="stat-total-patients">—</h3><p>Total Patients</p></div>
                </div>
                <div class="stat-card-admin" onclick="showSection('staff')" style="border-left-color:#7c3aed;">
                    <i class="fas fa-user-tie" style="color:#7c3aed;"></i>
                    <div><h3 id="stat-total-staff">—</h3><p>Total Staff</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#10b981;">
                    <i class="fas fa-calendar-check" style="color:#10b981;"></i>
                    <div><h3 id="stat-appointments-today">—</h3><p>Appointments Today</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#f59e0b;">
                    <i class="fas fa-file-invoice-dollar" style="color:#f59e0b;"></i>
                    <div><h3 id="stat-pending-bills">—</h3><p>Pending Bills</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#ef4444;">
                    <i class="fas fa-ambulance" style="color:#ef4444;"></i>
                    <div><h3 id="stat-active-emergencies">—</h3><p>Active Emergencies</p></div>
                </div>
                <div class="stat-card-admin" onclick="showSection('complaints')" style="border-left-color:#dc2626;">
                    <i class="fas fa-envelope-open-text" style="color:#dc2626;"></i>
                    <div><h3 id="stat-open-complaints">—</h3><p>Open Complaints</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#8b5cf6;">
                    <i class="fas fa-bed" style="color:#8b5cf6;"></i>
                    <div><h3 id="stat-available-rooms">—</h3><p>Available Rooms</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#0f766e;">
                    <i class="fas fa-flask" style="color:#0f766e;"></i>
                    <div><h3 id="stat-pending-lab">—</h3><p>Pending Lab Tests</p></div>
                </div>
                <div class="stat-card-admin" style="border-left-color:#0369a1;">
                    <i class="fas fa-prescription-bottle-alt" style="color:#0369a1;"></i>
                    <div><h3 id="stat-pending-rx">—</h3><p>Pending Prescriptions</p></div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-table-container">
                <div class="section-header">
                    <h2><i class="fas fa-history" style="color:#7c3aed;margin-right:6px;"></i>Recent Activity</h2>
                    <span style="font-size:.78rem;color:#94a3b8;">Last 10 actions</span>
                </div>
                <table class="data-table">
                    <thead><tr><th>User</th><th>Role</th><th>Action</th><th>Target</th><th>Time</th></tr></thead>
                    <tbody id="activity-body">
                        <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── STAFF MANAGEMENT SECTION ── -->
        <div id="section-staff" class="admin-section">
            <div style="display:grid;grid-template-columns:340px 1fr;gap:1.5rem;align-items:start;">

                <!-- Create Staff Form -->
                <div class="recent-table-container">
                    <h3 style="margin-bottom:1rem;color:#1e293b;">
                        <i class="fas fa-user-plus" style="color:#7c3aed;margin-right:6px;"></i>Register New Staff
                    </h3>
                    <form id="staffForm" autocomplete="off">
                        <input type="text" name="username" placeholder="Username *" required>
                        <input type="password" name="password" placeholder="Password (min 8 chars) *" minlength="8" required style="margin-top:.5rem;">
                        <input type="email" name="email" placeholder="Email Address *" required style="margin-top:.5rem;">
                        <input type="text" name="full_name" placeholder="Full Name *" required style="margin-top:.5rem;">
                        <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.5rem;margin-bottom:4px;">Role *</label>
                        <select name="role">
                            <option value="receptionist">Receptionist</option>
                            <option value="doctor">Doctor</option>
                            <option value="pharmacist">Pharmacist</option>
                            <option value="lab_technician">Lab Technician</option>
                            <option value="admin">Admin</option>
                        </select>
                        <div id="staff-form-error" class="form-error" style="display:none;"></div>
                        <button type="submit" class="btn-primary full-width" style="margin-top:1rem;background:#7c3aed;">
                            <i class="fas fa-save"></i> Create Staff Account
                        </button>
                    </form>
                </div>

                <!-- Staff Table -->
                <div class="recent-table-container">
                    <div class="section-header">
                        <h3 style="color:#1e293b;">Current Staff</h3>
                        <button onclick="loadStaff()" style="background:none;border:none;color:#7c3aed;cursor:pointer;font-size:.82rem;">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr><th>ID</th><th>Full Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody id="staff-table-body">
                            <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── COMPLAINTS INBOX SECTION ── -->
        <div id="section-complaints" class="admin-section">
            <div class="recent-table-container">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-envelope-open-text" style="color:#ef4444;margin-right:6px;"></i>
                        Patient Complaints
                        <span class="badge-count" id="complaints-heading-badge" style="display:none;">0</span>
                    </h2>
                    <button onclick="loadComplaints()" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:.82rem;">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Patient</th><th>Subject</th><th>Submitted</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="complaints-table-body">
                        <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- PATIENT HISTORY MODAL (for admin complaint review) -->
<div id="patientHistoryModal" class="modal">
    <div class="modal-box" style="max-width:720px;max-height:85vh;overflow-y:auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
            <h2 style="margin:0;"><i class="fas fa-history" style="color:#0891b2;margin-right:8px;"></i>
                Patient History — <span id="history-patient-name" style="color:#0891b2;"></span>
            </h2>
            <button onclick="closeModal('patientHistoryModal')" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:#94a3b8;">✕</button>
        </div>

        <div style="background:#eff6ff;border-radius:8px;padding:.65rem 1rem;margin-bottom:1rem;font-size:.83rem;color:#1e40af;border-left:3px solid #3b82f6;">
            <i class="fas fa-info-circle"></i>
            This is the patient's full visit history. Use it to verify the complaint against actual records.
        </div>

        <div id="history-loading" style="text-align:center;color:#94a3b8;padding:2rem;">
            <i class="fas fa-spinner fa-spin"></i> Loading history...
        </div>

        <!-- Medical Records -->
        <div id="history-records-section" style="display:none;margin-bottom:1.5rem;">
            <h3 style="font-size:.9rem;color:#1e293b;margin-bottom:.6rem;padding-bottom:.4rem;border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-notes-medical" style="color:#e11d48;margin-right:5px;"></i>Medical Records / Visits
            </h3>
            <div id="history-records"></div>
        </div>

        <!-- Appointments -->
        <div id="history-appts-section" style="display:none;margin-bottom:1.5rem;">
            <h3 style="font-size:.9rem;color:#1e293b;margin-bottom:.6rem;padding-bottom:.4rem;border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-calendar-check" style="color:#10b981;margin-right:5px;"></i>Appointments
            </h3>
            <div id="history-appts"></div>
        </div>

        <!-- Billing -->
        <div id="history-billing-section" style="display:none;">
            <h3 style="font-size:.9rem;color:#1e293b;margin-bottom:.6rem;padding-bottom:.4rem;border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-receipt" style="color:#f59e0b;margin-right:5px;"></i>Billing History
            </h3>
            <div id="history-billing"></div>
        </div>
    </div>
</div>

<!-- REPLY MODAL -->
<div id="replyModal" class="modal">
    <div class="modal-box" style="max-width:560px;">
        <h2><i class="fas fa-reply" style="color:#0891b2;margin-right:8px;"></i>Reply to Complaint</h2>
        <form id="replyForm">
            <input type="hidden" name="id" id="reply-complaint-id">
            <div id="reply-complaint-info" style="background:#f8fafc;border-radius:8px;padding:.9rem;margin-bottom:1rem;font-size:.88rem;"></div>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Update Status</label>
            <select name="status" id="reply-status">
                <option value="open">Open</option>
                <option value="in_review">In Review</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Reply *</label>
            <textarea name="reply" id="reply-text" placeholder="Write your reply to the patient..." style="height:130px;" required></textarea>
            <div id="reply-form-error" class="form-error" style="display:none;"></div>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#0891b2;">
                    <i class="fas fa-paper-plane"></i> Send Reply
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('replyModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/app.js"></script>
<script>
// ── Helpers ───────────────────────────────────────────────────────────────────
function doLogout() {
    fetch('api/auth/logout.php', { method:'POST' })
        .then(function() { window.location.href = 'login.php'; })
        .catch(function() { window.location.href = 'login.php'; });
}

function fmtDate(d) {
    if (!d) return '-';
    const dt = new Date(d);
    return dt.toLocaleDateString() + ' ' + dt.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
}

function showToast(msg, type) {
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:99999;padding:12px 20px;border-radius:8px;font-size:.9rem;font-weight:500;box-shadow:0 4px 15px rgba(0,0,0,.2);color:white;background:' + (type==='success'?'#22c55e':'#ef4444') + ';';
    document.body.appendChild(t);
    setTimeout(function(){ t.remove(); }, 3500);
}

// ── Navigation ────────────────────────────────────────────────────────────────
function showSection(name) {
    document.querySelectorAll('.admin-section').forEach(function(s){ s.classList.remove('active'); });
    document.querySelectorAll('.sidebar-nav a').forEach(function(a){ a.classList.remove('active'); });
    document.getElementById('section-' + name).classList.add('active');
    const navEl = document.getElementById('nav-' + name);
    if (navEl) navEl.classList.add('active');

    if (name === 'staff')      loadStaff();
    if (name === 'complaints') loadComplaints();
}

// ── Overview ──────────────────────────────────────────────────────────────────
function loadOverview() {
    fetchStats();
    fetchActivity();
}

function fetchStats() {
    fetch('api/admin/get_overview.php')
        .then(r => r.json())
        .then(function(d) {
            if (d.error) { showOverviewError(d.error); return; }
            document.getElementById('stat-total-patients').textContent     = d.total_patients      ?? '—';
            document.getElementById('stat-total-staff').textContent        = d.total_staff         ?? '—';
            document.getElementById('stat-appointments-today').textContent = d.appointments_today  ?? '—';
            document.getElementById('stat-pending-bills').textContent      = d.pending_bills       ?? '—';
            document.getElementById('stat-active-emergencies').textContent = d.active_emergencies  ?? '—';
            document.getElementById('stat-open-complaints').textContent    = d.open_complaints     ?? '—';
            document.getElementById('stat-available-rooms').textContent    = d.available_rooms     ?? '—';
            document.getElementById('stat-pending-lab').textContent        = d.pending_lab         ?? '—';
            document.getElementById('stat-pending-rx').textContent         = d.pending_rx          ?? '—';
            document.getElementById('overview-error').style.display = 'none';
        })
        .catch(function() { showOverviewError('Failed to load overview stats. Please refresh.'); });
}

function showOverviewError(msg) {
    const el = document.getElementById('overview-error');
    el.textContent = msg;
    el.style.display = 'block';
}

function fetchActivity() {
    fetch('api/admin/get_activity.php')
        .then(r => r.json())
        .then(function(data) {
            const tbody = document.getElementById('activity-body');
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:1.5rem;">No activity recorded yet.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            data.forEach(function(row) {
                tbody.innerHTML += '<tr>' +
                    '<td><strong>' + (row.username||'—') + '</strong></td>' +
                    '<td>' + (row.role||'—') + '</td>' +
                    '<td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:.78rem;">' + (row.action||'—') + '</code></td>' +
                    '<td style="font-size:.82rem;color:#64748b;">' + (row.target||'—') + '</td>' +
                    '<td style="font-size:.78rem;color:#94a3b8;">' + fmtDate(row.created_at) + '</td>' +
                '</tr>';
            });
        })
        .catch(function() {
            document.getElementById('activity-body').innerHTML =
                '<tr><td colspan="5" style="text-align:center;color:red;">Error loading activity.</td></tr>';
        });
}

// ── Staff Management ──────────────────────────────────────────────────────────
const ROLE_COLORS = {
    admin:'#7c3aed', doctor:'#0369a1', receptionist:'#065f46',
    pharmacist:'#92400e', lab_technician:'#0f766e'
};
const ROLE_LABELS = {
    admin:'Admin', doctor:'Doctor', receptionist:'Receptionist',
    pharmacist:'Pharmacist', lab_technician:'Lab Technician'
};

function loadStaff() {
    fetch('api/users/get_users.php')
        .then(r => r.json())
        .then(function(data) {
            const tbody = document.getElementById('staff-table-body');
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">No staff accounts found.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            data.forEach(function(u) {
                const color  = ROLE_COLORS[u.role] || '#374151';
                const label  = ROLE_LABELS[u.role] || u.role;
                const active = parseInt(u.is_active) === 1;
                const isSelf = parseInt(u.id) === window.SESSION.userId;

                const statusBadge = active
                    ? '<span class="status-active">Active</span>'
                    : '<span class="status-inactive">Inactive</span>';

                const toggleBtn = isSelf ? '' : (active
                    ? '<button onclick="toggleStaff(' + u.id + ',0)" style="padding:3px 8px;background:#fef3c7;color:#92400e;border:none;border-radius:4px;cursor:pointer;font-size:.75rem;margin-right:4px;"><i class="fas fa-ban"></i> Deactivate</button>'
                    : '<button onclick="toggleStaff(' + u.id + ',1)" style="padding:3px 8px;background:#d1fae5;color:#065f46;border:none;border-radius:4px;cursor:pointer;font-size:.75rem;margin-right:4px;"><i class="fas fa-check"></i> Reactivate</button>');

                const removeBtn = isSelf ? '' :
                    '<button onclick="removeStaff(' + u.id + ',\'' + u.username.replace(/'/g,"\\'") + '\')" style="padding:3px 8px;background:#fee2e2;color:#991b1b;border:none;border-radius:4px;cursor:pointer;font-size:.75rem;"><i class="fas fa-trash"></i> Remove</button>';

                tbody.innerHTML += '<tr>' +
                    '<td>' + u.id + '</td>' +
                    '<td><strong>' + (u.full_name||'-') + '</strong></td>' +
                    '<td>' + u.username + '</td>' +
                    '<td><span style="background:' + color + '20;color:' + color + ';padding:2px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">' + label + '</span></td>' +
                    '<td>' + statusBadge + '</td>' +
                    '<td>' + toggleBtn + removeBtn + '</td>' +
                '</tr>';
            });
        })
        .catch(function() {
            document.getElementById('staff-table-body').innerHTML =
                '<tr><td colspan="6" style="text-align:center;color:red;">Error loading staff.</td></tr>';
        });
}

document.getElementById('staffForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const errEl = document.getElementById('staff-form-error');
    errEl.style.display = 'none';
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    btn.disabled = true;

    try {
        const res = await fetch('api/users/add_user.php', { method:'POST', body:new FormData(this) });
        // add_user.php redirects — check the final URL
        const url = new URL(res.url);
        if (url.searchParams.get('status') === 'created') {
            showToast('Staff account created!', 'success');
            this.reset();
            loadStaff();
        } else {
            const err = url.searchParams.get('error') || 'unknown';
            if (err === 'username_exists') {
                errEl.textContent = 'Username already exists.';
            } else if (err === 'missing_fields') {
                errEl.textContent = 'All fields are required.';
            } else {
                errEl.textContent = 'Error: ' + err;
            }
            errEl.style.display = 'block';
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-save"></i> Create Staff Account';
        btn.disabled = false;
    }
});

function toggleStaff(id, isActive) {
    const action = isActive === 1 ? 'reactivate' : 'deactivate';
    if (!confirm((isActive === 1 ? 'Reactivate' : 'Deactivate') + ' this staff account?')) return;
    const fd = new FormData();
    fd.append('id', id);
    fd.append('is_active', isActive);
    fetch('api/users/update_status.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') { showToast(data.message, 'success'); loadStaff(); }
            else showToast('Error: ' + data.message, 'error');
        });
}

function removeStaff(id, username) {
    if (!confirm('Permanently remove "' + username + '"? This cannot be undone.')) return;
    const fd = new FormData();
    fd.append('id', id);
    fetch('api/users/remove_user.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') { showToast('Staff account removed.', 'success'); loadStaff(); }
            else showToast('Error: ' + data.message, 'error');
        });
}

// ── Complaints ────────────────────────────────────────────────────────────────
const COMPLAINT_COLORS = { open:'#ef4444', in_review:'#f59e0b', resolved:'#22c55e', closed:'#94a3b8' };
const COMPLAINT_LABELS = { open:'Open', in_review:'In Review', resolved:'Resolved', closed:'Closed' };
let allComplaints = [];

function loadComplaints() {
    fetch('api/complaints/get_complaints.php')
        .then(r => r.json())
        .then(function(data) {
            allComplaints = Array.isArray(data) ? data : [];
            const tbody = document.getElementById('complaints-table-body');

            // Update badge counts
            const openCount = allComplaints.filter(function(c){ return c.status === 'open' || c.status === 'in_review'; }).length;
            ['complaints-badge','complaints-heading-badge'].forEach(function(id) {
                const el = document.getElementById(id);
                if (el) { el.textContent = openCount; el.style.display = openCount > 0 ? '' : 'none'; }
            });

            if (!allComplaints.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">No complaints received.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            allComplaints.forEach(function(c) {
                const sc = COMPLAINT_COLORS[c.status] || '#94a3b8';
                const sl = COMPLAINT_LABELS[c.status] || c.status;
                tbody.innerHTML += '<tr>' +
                    '<td>#' + c.id + '</td>' +
                    '<td>' + (c.patient_name||'N/A') + '</td>' +
                    '<td>' + c.subject + '</td>' +
                    '<td style="font-size:.82rem;">' + fmtDate(c.created_at) + '</td>' +
                    '<td><span style="background:' + sc + '20;color:' + sc + ';padding:2px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">' + sl + '</span></td>' +
                    '<td><button onclick="openReplyModal(' + c.id + ')" style="padding:3px 10px;background:#e0f2fe;color:#0369a1;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;"><i class="fas fa-reply"></i> Reply</button>' +
                    ' <button onclick="viewPatientHistory(' + c.patient_id + ',this)" data-name="' + (c.patient_name||'N/A').replace(/"/g,'&quot;') + '" style="padding:3px 10px;background:#f0fdf4;color:#166534;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;"><i class="fas fa-history"></i> View History</button></td>' +
                '</tr>';
            });
        })
        .catch(function() {
            document.getElementById('complaints-table-body').innerHTML =
                '<tr><td colspan="6" style="text-align:center;color:red;">Error loading complaints.</td></tr>';
        });
}


// ── View patient history for complaint verification ────────────────────────
function viewPatientHistory(patientId, btn) {
    var patientName = btn ? btn.getAttribute('data-name') : 'Patient';
    document.getElementById('history-patient-name').textContent = patientName;
    document.getElementById('history-loading').style.display    = '';
    document.getElementById('history-records-section').style.display = 'none';
    document.getElementById('history-appts-section').style.display   = 'none';
    document.getElementById('history-billing-section').style.display = 'none';
    openModal('patientHistoryModal');

    // Load medical records
    fetch('api/patients/get_patient_history.php?id=' + patientId)
        .then(function(r) { return r.json(); })
        .then(function(records) {
            document.getElementById('history-loading').style.display = 'none';
            const recDiv = document.getElementById('history-records');
            if (!Array.isArray(records) || !records.length) {
                recDiv.innerHTML = '<div style="color:#94a3b8;font-size:.85rem;padding:.5rem 0;">No medical records found.</div>';
            } else {
                recDiv.innerHTML = records.map(function(r) {
                    return '<div style="background:#f8fafc;border-radius:8px;padding:.8rem 1rem;margin-bottom:.6rem;border-left:3px solid #e11d48;">' +
                        '<div style="display:flex;justify-content:space-between;margin-bottom:.3rem;">' +
                        '<strong style="font-size:.88rem;color:#1e293b;">' + fmtDate(r.visit_date) + '</strong>' +
                        '<span style="font-size:.78rem;color:#64748b;">Dr. ' + (r.doctor_name||'N/A') + '</span>' +
                        '</div>' +
                        '<div style="font-size:.83rem;"><strong>Diagnosis:</strong> ' + (r.diagnosis||'—') + '</div>' +
                        (r.treatment_plan ? '<div style="font-size:.83rem;color:#64748b;margin-top:2px;"><strong>Treatment:</strong> ' + r.treatment_plan + '</div>' : '') +
                        (r.prescribed_medicine ? '<div style="font-size:.83rem;color:#64748b;margin-top:2px;"><strong>Medicine:</strong> ' + r.prescribed_medicine + '</div>' : '') +
                        (r.notes ? '<div style="font-size:.82rem;color:#94a3b8;margin-top:2px;font-style:italic;">' + r.notes + '</div>' : '') +
                        '</div>';
                }).join('');
            }
            document.getElementById('history-records-section').style.display = '';
        });

    // Load appointments — use staff appointments endpoint filtered by patient
    fetch('api/appointments/get_appointment.php?patient_id=' + patientId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            const appts = Array.isArray(data) ? data : (data.appointments || []);
            const apptDiv = document.getElementById('history-appts');
            if (!appts.length) {
                apptDiv.innerHTML = '<div style="color:#94a3b8;font-size:.85rem;padding:.5rem 0;">No appointments found.</div>';
            } else {
                const statusColors = { pending:'#f59e0b', confirmed:'#3b82f6', completed:'#22c55e', cancelled:'#94a3b8' };
                apptDiv.innerHTML = appts.slice(0,10).map(function(a) {
                    const sc = statusColors[a.status] || '#94a3b8';
                    return '<div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#f8fafc;border-radius:6px;margin-bottom:.4rem;font-size:.83rem;">' +
                        '<span>' + fmtDate(a.appointment_date) + ' — ' + (a.reason||'No reason') + '</span>' +
                        '<span style="background:' + sc + '20;color:' + sc + ';padding:1px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">' + a.status + '</span>' +
                        '</div>';
                }).join('');
            }
            document.getElementById('history-appts-section').style.display = '';
        })
        .catch(function() {
            document.getElementById('history-appts').innerHTML = '<div style="color:#94a3b8;font-size:.85rem;">Could not load appointments.</div>';
            document.getElementById('history-appts-section').style.display = '';
        });

    // Load billing — filter client-side since get_billing returns all
    fetch('api/billing/get_billing.php')
        .then(function(r) { return r.json(); })
        .then(function(allBills) {
            const bills = Array.isArray(allBills)
                ? allBills.filter(function(b){ return parseInt(b.patient_id) === parseInt(patientId); })
                : [];
            const billDiv = document.getElementById('history-billing');
            if (!bills.length) {
                billDiv.innerHTML = '<div style="color:#94a3b8;font-size:.85rem;padding:.5rem 0;">No billing records found.</div>';
            } else {
                const totalPaid = bills.filter(function(b){ return b.status==='paid'; })
                                       .reduce(function(s,b){ return s+parseFloat(b.amount); }, 0);
                billDiv.innerHTML =
                    '<div style="font-size:.82rem;color:#166534;font-weight:600;margin-bottom:.5rem;">Total paid: ETB ' + totalPaid.toFixed(2) + '</div>' +
                    bills.slice(0,10).map(function(b) {
                        const isPaid = b.status === 'paid';
                        const sc = isPaid ? '#22c55e' : b.status === 'cancelled' ? '#94a3b8' : '#f59e0b';
                        return '<div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem .75rem;background:#f8fafc;border-radius:6px;margin-bottom:.4rem;font-size:.83rem;">' +
                            '<span>#INV-' + b.id + ' &nbsp;·&nbsp; ' + (b.description||b.billing_type||'—') + '</span>' +
                            '<span><strong>ETB ' + parseFloat(b.amount).toFixed(2) + '</strong> &nbsp;' +
                            '<span style="background:' + sc + '20;color:' + sc + ';padding:1px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">' + b.status + '</span></span>' +
                            '</div>';
                    }).join('');
            }
            document.getElementById('history-billing-section').style.display = '';
        })
        .catch(function() {
            document.getElementById('history-billing').innerHTML = '<div style="color:#94a3b8;font-size:.85rem;">Could not load billing.</div>';
            document.getElementById('history-billing-section').style.display = '';
        });
}

function openReplyModal(id) {
    const c = allComplaints.find(function(x){ return x.id == id; });
    if (!c) return;
    document.getElementById('reply-complaint-id').value = id;
    document.getElementById('reply-status').value = c.status;
    document.getElementById('reply-text').value = c.admin_reply || '';
    document.getElementById('reply-form-error').style.display = 'none';
    document.getElementById('reply-complaint-info').innerHTML =
        '<strong>Patient:</strong> ' + (c.patient_name||'N/A') + '<br>' +
        '<strong>Subject:</strong> ' + c.subject + '<br>' +
        '<div style="margin-top:.5rem;color:#64748b;">' + c.message + '</div>';
    openModal('replyModal');
}

document.getElementById('replyForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const errEl = document.getElementById('reply-form-error');
    const reply = document.getElementById('reply-text').value.trim();
    if (!reply) {
        errEl.textContent = 'Reply cannot be empty.';
        errEl.style.display = 'block';
        return;
    }
    errEl.style.display = 'none';
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    btn.disabled = true;
    try {
        const res  = await fetch('api/complaints/reply_complaint.php', { method:'POST', body:new FormData(this) });
        const data = await res.json();
        if (data.status === 'success') {
            closeModal('replyModal');
            showToast('Reply sent!', 'success');
            loadComplaints();
        } else {
            errEl.textContent = data.message || 'Error sending reply.';
            errEl.style.display = 'block';
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Reply';
        btn.disabled = false;
    }
});

// ── Init ──────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    loadOverview();
});
</script>
</body>
</html>
