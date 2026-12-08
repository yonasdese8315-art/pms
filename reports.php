<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
// Only receptionist and admin
if (!in_array($_SESSION['role'], ['receptionist', 'admin'])) {
    header("Location: dashboard.php?error=unauthorized"); exit();
}
$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role     = htmlspecialchars($_SESSION['role']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | CareStream PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>if(window.location.protocol==='file:')window.location.href='http://localhost/pms/reports.php';</script>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-logo">
                <div class="sidebar-logo-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="sidebar-logo-text">HealthCare <span>PMS</span></div>
            </a>
            <div id="role-badge" style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:600;margin-top:6px;background:#065f46;color:white;">Receptionist</div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="dashboard.php#patients-section"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li><a href="dashboard.php#appointments-section"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="dashboard.php#emergency-section"><i class="fas fa-ambulance"></i> Emergency</a></li>
                <li><a href="billing.html"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="#" onclick="logout();return false;" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div>
                <span>Reports | <strong><?= $username ?></strong></span>
                <span style="margin-left:10px;font-size:.8rem;padding:3px 10px;border-radius:20px;background:#dcfce7;color:#065f46;">Receptionist</span>
            </div>
            <div style="display:flex;gap:8px;">
                <a href="api/reports/export_patients.php" class="btn-secondary" style="text-decoration:none;font-size:.82rem;padding:.45rem .9rem;">
                    <i class="fas fa-file-export"></i> Export Patients CSV
                </a>
                <button onclick="loadReports()" style="background:none;border:1px solid #e2e8f0;padding:.4rem .9rem;border-radius:6px;cursor:pointer;font-size:.82rem;color:#64748b;">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>

        <div id="report-error" style="display:none;" class="alert alert-danger"></div>

        <!-- STAT CARDS ROW 1 — Patients -->
        <h3 style="color:#1e293b;margin-bottom:.75rem;font-size:1rem;"><i class="fas fa-users" style="color:#3b82f6;margin-right:6px;"></i>Patients</h3>
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.5rem;">
            <div class="stat-card"><i class="fas fa-users" style="color:#3b82f6;"></i><div class="stat-info"><h3 id="r-total-patients">—</h3><p>Total</p></div></div>
            <div class="stat-card"><i class="fas fa-user-check" style="color:#22c55e;"></i><div class="stat-info"><h3 id="r-active-patients">—</h3><p>Active</p></div></div>
            <div class="stat-card"><i class="fas fa-bed" style="color:#f59e0b;"></i><div class="stat-info"><h3 id="r-admitted-patients">—</h3><p>Admitted</p></div></div>
            <div class="stat-card"><i class="fas fa-sign-out-alt" style="color:#94a3b8;"></i><div class="stat-info"><h3 id="r-discharged-patients">—</h3><p>Discharged</p></div></div>
        </div>

        <!-- STAT CARDS ROW 2 — Appointments -->
        <h3 style="color:#1e293b;margin-bottom:.75rem;font-size:1rem;"><i class="fas fa-calendar-check" style="color:#10b981;margin-right:6px;"></i>Appointments</h3>
        <div class="stats-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:1.5rem;">
            <div class="stat-card"><i class="fas fa-calendar" style="color:#10b981;"></i><div class="stat-info"><h3 id="r-total-appt">—</h3><p>Total</p></div></div>
            <div class="stat-card"><i class="fas fa-clock" style="color:#f59e0b;"></i><div class="stat-info"><h3 id="r-pending-appt">—</h3><p>Pending</p></div></div>
            <div class="stat-card"><i class="fas fa-check" style="color:#3b82f6;"></i><div class="stat-info"><h3 id="r-confirmed-appt">—</h3><p>Confirmed</p></div></div>
            <div class="stat-card"><i class="fas fa-check-double" style="color:#22c55e;"></i><div class="stat-info"><h3 id="r-completed-appt">—</h3><p>Completed</p></div></div>
            <div class="stat-card"><i class="fas fa-times" style="color:#ef4444;"></i><div class="stat-info"><h3 id="r-cancelled-appt">—</h3><p>Cancelled</p></div></div>
        </div>

        <!-- STAT CARDS ROW 3 — Billing -->
        <h3 style="color:#1e293b;margin-bottom:.75rem;font-size:1rem;"><i class="fas fa-file-invoice-dollar" style="color:#f59e0b;margin-right:6px;"></i>Billing</h3>
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.5rem;">
            <div class="stat-card"><i class="fas fa-file-invoice" style="color:#f59e0b;"></i><div class="stat-info"><h3 id="r-total-bills">—</h3><p>Total Invoices</p></div></div>
            <div class="stat-card"><i class="fas fa-hourglass-half" style="color:#ef4444;"></i><div class="stat-info"><h3 id="r-pending-bills">—</h3><p>Pending</p></div></div>
            <div class="stat-card"><i class="fas fa-check-circle" style="color:#22c55e;"></i><div class="stat-info"><h3 id="r-paid-bills">—</h3><p>Paid</p></div></div>
            <div class="stat-card"><i class="fas fa-coins" style="color:#7c3aed;"></i><div class="stat-info"><h3 id="r-total-revenue">—</h3><p>Total Revenue</p></div></div>
        </div>

        <!-- TWO COLUMN — Diagnoses + Monthly Appointments -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

            <!-- Top Diagnoses -->
            <div class="recent-table-container">
                <div class="section-header">
                    <h2><i class="fas fa-stethoscope" style="color:#e11d48;margin-right:6px;"></i>Top Diagnoses</h2>
                </div>
                <table class="data-table">
                    <thead><tr><th>Diagnosis</th><th>Count</th></tr></thead>
                    <tbody id="diagnoses-body">
                        <tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Monthly Appointments -->
            <div class="recent-table-container">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line" style="color:#10b981;margin-right:6px;"></i>Appointments by Month</h2>
                </div>
                <table class="data-table">
                    <thead><tr><th>Month</th><th>Appointments</th></tr></thead>
                    <tbody id="monthly-body">
                        <tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Lab + Rooms + Emergency -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem;">
            <div class="recent-table-container">
                <h3 style="margin-bottom:.75rem;color:#1e293b;font-size:.95rem;"><i class="fas fa-flask" style="color:#0f766e;margin-right:6px;"></i>Lab Tests</h3>
                <div style="display:flex;flex-direction:column;gap:.5rem;">
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid #f1f5f9;">
                        <span style="color:#64748b;font-size:.88rem;">Total</span><strong id="r-total-lab">—</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid #f1f5f9;">
                        <span style="color:#64748b;font-size:.88rem;">Completed</span><strong id="r-completed-lab" style="color:#22c55e;">—</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;">
                        <span style="color:#64748b;font-size:.88rem;">Pending</span><strong id="r-pending-lab" style="color:#f59e0b;">—</strong>
                    </div>
                </div>
            </div>
            <div class="recent-table-container">
                <h3 style="margin-bottom:.75rem;color:#1e293b;font-size:.95rem;"><i class="fas fa-bed" style="color:#8b5cf6;margin-right:6px;"></i>Rooms</h3>
                <div style="display:flex;flex-direction:column;gap:.5rem;">
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid #f1f5f9;">
                        <span style="color:#64748b;font-size:.88rem;">Total</span><strong id="r-total-rooms">—</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid #f1f5f9;">
                        <span style="color:#64748b;font-size:.88rem;">Available</span><strong id="r-available-rooms" style="color:#22c55e;">—</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;">
                        <span style="color:#64748b;font-size:.88rem;">Full</span><strong id="r-full-rooms" style="color:#ef4444;">—</strong>
                    </div>
                </div>
            </div>
            <div class="recent-table-container">
                <h3 style="margin-bottom:.75rem;color:#1e293b;font-size:.95rem;"><i class="fas fa-ambulance" style="color:#ef4444;margin-right:6px;"></i>Emergency</h3>
                <div style="display:flex;flex-direction:column;gap:.5rem;">
                    <div style="display:flex;justify-content:space-between;padding:.5rem 0;">
                        <span style="color:#64748b;font-size:.88rem;">Active Cases</span><strong id="r-active-emergency" style="color:#ef4444;">—</strong>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function logout(){fetch('api/auth/logout.php',{method:'POST'}).then(function(){window.location.href='login.php';}).catch(function(){window.location.href='login.php';});}

function loadReports() {
    fetch('api/reports/get_stats.php')
        .then(r => r.json())
        .then(function(d) {
            if (d.error) {
                document.getElementById('report-error').textContent = d.error;
                document.getElementById('report-error').style.display = 'block';
                return;
            }
            // Patients
            document.getElementById('r-total-patients').textContent     = d.total_patients;
            document.getElementById('r-active-patients').textContent    = d.active_patients;
            document.getElementById('r-admitted-patients').textContent  = d.admitted_patients;
            document.getElementById('r-discharged-patients').textContent= d.discharged_patients;
            // Appointments
            document.getElementById('r-total-appt').textContent     = d.total_appointments;
            document.getElementById('r-pending-appt').textContent   = d.pending_appointments;
            document.getElementById('r-confirmed-appt').textContent = d.confirmed_appointments;
            document.getElementById('r-completed-appt').textContent = d.completed_appointments;
            document.getElementById('r-cancelled-appt').textContent = d.cancelled_appointments;
            // Billing
            document.getElementById('r-total-bills').textContent   = d.total_bills;
            document.getElementById('r-pending-bills').textContent = d.pending_bills;
            document.getElementById('r-paid-bills').textContent    = d.paid_bills;
            document.getElementById('r-total-revenue').textContent = parseFloat(d.total_revenue).toFixed(2);
            // Lab
            document.getElementById('r-total-lab').textContent     = d.total_lab_tests;
            document.getElementById('r-completed-lab').textContent = d.completed_lab_tests;
            document.getElementById('r-pending-lab').textContent   = d.pending_lab_tests;
            // Rooms
            document.getElementById('r-total-rooms').textContent    = d.total_rooms;
            document.getElementById('r-available-rooms').textContent= d.available_rooms;
            document.getElementById('r-full-rooms').textContent     = d.full_rooms;
            // Emergency
            document.getElementById('r-active-emergency').textContent = d.active_emergencies;

            // Top diagnoses
            const diagBody = document.getElementById('diagnoses-body');
            if (!d.top_diagnoses || !d.top_diagnoses.length) {
                diagBody.innerHTML = '<tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:1rem;">No records yet</td></tr>';
            } else {
                diagBody.innerHTML = '';
                d.top_diagnoses.forEach(function(row) {
                    diagBody.innerHTML += '<tr><td>' + row.diagnosis + '</td><td><strong>' + row.count + '</strong></td></tr>';
                });
            }

            // Monthly appointments
            const monthBody = document.getElementById('monthly-body');
            if (!d.appointments_by_month || !d.appointments_by_month.length) {
                monthBody.innerHTML = '<tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:1rem;">No data yet</td></tr>';
            } else {
                monthBody.innerHTML = '';
                d.appointments_by_month.forEach(function(row) {
                    monthBody.innerHTML += '<tr><td>' + row.month + '</td><td><strong>' + row.count + '</strong></td></tr>';
                });
            }
        })
        .catch(function() {
            document.getElementById('report-error').textContent = 'Error loading reports. Please try again.';
            document.getElementById('report-error').style.display = 'block';
        });
}

document.addEventListener('DOMContentLoaded', loadReports);
</script>
</body>
</html>
