<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if ($_SESSION['role'] !== 'lab_technician' && $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php"); exit();
}
$username = htmlspecialchars($_SESSION['username'] ?? 'Lab Tech');
$role     = htmlspecialchars($_SESSION['role']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Portal | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        if (window.location.protocol === 'file:') window.location.href = 'http://localhost/pms/lab_portal.php';
        window.SESSION = { username: "<?= $username ?>", role: "<?= $role ?>", userId: "<?= $_SESSION['user_id'] ?? 0 ?>" };
    </script>
</head>
<body>
<div class="dashboard-wrapper">

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="lab_portal.php" class="sidebar-logo">
                <div class="sidebar-logo-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="sidebar-logo-text">HealthCare <span>PMS</span></div>
            </a>
            <div id="role-badge" style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:600;margin-top:6px;background:#0f766e;color:white;">Lab Technician</div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="lab_portal.php" class="active"><i class="fas fa-flask"></i> Lab Tests</a></li>
                <li><a href="#" onclick="logout(); return false;" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div>
                <span>Lab Portal | <strong><?= $username ?></strong></span>
                <span style="margin-left:10px;font-size:.8rem;padding:3px 10px;border-radius:20px;background:#ccfbf1;color:#0f766e;">Lab Technician</span>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
            <div class="stat-card">
                <i class="fas fa-clock" style="color:#f59e0b;"></i>
                <div class="stat-info"><h3 id="stat-requested">0</h3><p>Requested</p></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-spinner" style="color:#3b82f6;"></i>
                <div class="stat-info"><h3 id="stat-inprogress">0</h3><p>In Progress</p></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle" style="color:#22c55e;"></i>
                <div class="stat-info"><h3 id="stat-completed">0</h3><p>Completed Today</p></div>
            </div>
        </div>

        <!-- FILTER TABS -->
        <div style="display:flex;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
            <button onclick="filterTests('all')"         id="tab-all"         class="tab-btn tab-active">All</button>
            <button onclick="filterTests('requested')"   id="tab-requested"   class="tab-btn">Requested</button>
            <button onclick="filterTests('in_progress')" id="tab-in_progress" class="tab-btn">In Progress</button>
            <button onclick="filterTests('completed')"   id="tab-completed"   class="tab-btn">Completed</button>
        </div>

        <!-- TESTS TABLE -->
        <div class="recent-table-container">
            <div class="section-header">
                <h2><i class="fas fa-flask" style="color:#0f766e;margin-right:6px;"></i>Lab Test Queue</h2>
                <button onclick="loadTests()" style="background:none;border:none;color:#0f766e;cursor:pointer;font-size:.82rem;">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Patient</th><th>Test</th><th>Requested By</th><th>Payment</th><th>Date</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody id="tests-table-body">
                    <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:1.5rem;">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- WRITE LAB RESULT MODAL -->
<div id="resultModal" class="modal">
    <div class="modal-box" style="max-width:500px;">
        <h2><i class="fas fa-file-medical" style="color:#0f766e;margin-right:8px;"></i>Write Lab Result</h2>
        <div style="background:#f0fdf4;border-radius:6px;padding:.6rem .9rem;margin-bottom:.75rem;font-size:.82rem;color:#065f46;border-left:3px solid #22c55e;">
            <i class="fas fa-info-circle"></i>
            You are writing a <strong>lab test result</strong> — not a medical diagnosis.
            The doctor will interpret this result and update the patient's medical record.
        </div>
        <form id="resultForm">
            <input type="hidden" name="test_id" id="result-test-id">
            <p id="result-test-info" style="font-size:.88rem;color:#64748b;margin-bottom:.75rem;background:#f8fafc;padding:.6rem .8rem;border-radius:6px;"></p>
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Lab Result *</label>
            <textarea name="result" id="result-text" placeholder="Enter test findings, values, observations..." style="height:130px;" required></textarea>
            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#0f766e;">
                    <i class="fas fa-file-medical"></i> Submit Lab Result
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('resultModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.tab-btn { padding:.45rem 1rem; border:1px solid #e2e8f0; background:white; border-radius:6px; cursor:pointer; font-size:.85rem; color:#64748b; transition:all .2s; }
.tab-btn:hover { background:#f1f5f9; }
.tab-active { background:#0f766e; color:white; border-color:#0f766e; }
</style>

<script src="assets/js/app.js"></script>
<script>
function logout() {
    fetch('api/auth/logout.php', { method:'POST' })
        .then(function() { window.location.href = 'login.php'; })
        .catch(function() { window.location.href = 'login.php'; });
}

let allTests = [];
let currentFilter = 'all';

document.addEventListener('DOMContentLoaded', function() {
    loadTests();
});

function loadTests() {
    fetch('api/lab/get_tests.php')
        .then(function(r) {
            if (!r.ok) {
                return r.json().then(function(err) {
                    throw new Error(err.message || 'HTTP ' + r.status);
                });
            }
            return r.json();
        })
        .then(function(data) {
            if (data && data.status === 'error') {
                document.getElementById('tests-table-body').innerHTML =
                    '<tr><td colspan="8" style="text-align:center;color:#ef4444;padding:1.5rem;"><i class="fas fa-exclamation-triangle"></i> ' + data.message + '</td></tr>';
                return;
            }
            allTests = Array.isArray(data) ? data : [];
            updateStats();
            renderTests(currentFilter);
        })
        .catch(function(err) {
            document.getElementById('tests-table-body').innerHTML =
                '<tr><td colspan="8" style="text-align:center;color:#ef4444;padding:1.5rem;"><i class="fas fa-exclamation-triangle"></i> Error: ' + err.message + '</td></tr>';
        });
}

function updateStats() {
    document.getElementById('stat-requested').textContent =
        allTests.filter(function(t){ return t.status === 'requested'; }).length;
    document.getElementById('stat-inprogress').textContent =
        allTests.filter(function(t){ return t.status === 'in_progress'; }).length;
    const today = new Date().toDateString();
    document.getElementById('stat-completed').textContent =
        allTests.filter(function(t){
            return t.status === 'completed' && new Date(t.completed_at).toDateString() === today;
        }).length;
}

function filterTests(status) {
    currentFilter = status;
    document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('tab-active'); });
    document.getElementById('tab-' + status).classList.add('tab-active');
    renderTests(status);
}

function renderTests(status) {
    const tbody = document.getElementById('tests-table-body');
    const list  = status === 'all' ? allTests : allTests.filter(function(t){ return t.status === status; });

    if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:1.5rem;">No tests found.</td></tr>';
        return;
    }

    const statusColors = { requested:'#f59e0b', in_progress:'#3b82f6', completed:'#22c55e', cancelled:'#94a3b8' };
    const statusLabels = { requested:'Requested', in_progress:'In Progress', completed:'Completed', cancelled:'Cancelled' };

    tbody.innerHTML = '';
    list.forEach(function(t) {
        const sc      = statusColors[t.status] || '#94a3b8';
        const sl      = statusLabels[t.status] || t.status;
        const isPaid  = t.payment_paid === true || t.payment_paid === 1;

        // Payment badge
        const payBadge = isPaid
            ? `<span style="background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;">
                   <i class="fas fa-check-circle"></i> Paid
               </span>`
            : `<span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;">
                   <i class="fas fa-clock"></i> Awaiting Payment
               </span>`;

        // Action buttons — always active, payment is enforced server-side
        let actions = '';
        if (t.status === 'requested') {
            actions = `<button onclick="startTest(${t.id})"
                           style="padding:4px 10px;background:#dbeafe;color:#1d4ed8;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;">
                           <i class="fas fa-play"></i> Start
                       </button>`;
        }
        if (t.status === 'in_progress') {
            actions = `<button onclick="openResultModal(${t.id},'${(t.test_name||'').replace(/'/g,"\\'")}','${(t.patient_name||'').replace(/'/g,"\\'")}' )"
                           style="padding:4px 10px;background:#d1fae5;color:#065f06;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;">
                           <i class="fas fa-file-medical"></i> Write Result
                       </button>`;
        }
        if (t.status === 'completed') {
            actions = `<span style="font-size:.78rem;color:#22c55e;"><i class="fas fa-check"></i> Done</span>`;
        }
        if (t.status === 'cancelled') {
            actions = `<span style="font-size:.78rem;color:#94a3b8;"><i class="fas fa-ban"></i> Cancelled</span>`;
        }

        tbody.innerHTML += `<tr>
            <td>#${t.id}</td>
            <td>${t.patient_name || 'N/A'}</td>
            <td><strong>${t.test_name}</strong></td>
            <td>${t.doctor_name || 'N/A'}</td>
            <td>${payBadge}</td>
            <td>${formatDate(t.requested_at)}</td>
            <td><span style="background:${sc}20;color:${sc};padding:2px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">${sl}</span></td>
            <td>${actions}</td>
        </tr>`;
    });
}

function startTest(id) {
    const fd = new FormData();
    fd.append('test_id', id);
    fd.append('status', 'in_progress');
    fetch('api/lab/update_status.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') { showToast('Test marked as In Progress.', 'success'); loadTests(); }
            else showToast('Error: ' + data.message, 'error');
        });
}

function openResultModal(id, testName, patientName) {
    document.getElementById('result-test-id').value = id;
    document.getElementById('result-test-info').textContent =
        'Test: ' + testName + '  ·  Patient: ' + patientName;
    document.getElementById('result-text').value = '';
    openModal('resultModal');
}

document.getElementById('resultForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
    btn.disabled = true;
    try {
        const res  = await fetch('api/lab/add_result.php', { method:'POST', body:new FormData(this) });
        const data = await res.json();
        if (data.status === 'success') {
            closeModal('resultModal');
            showToast('Result uploaded successfully!', 'success');
            loadTests();
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-file-medical"></i> Submit Lab Result';
        btn.disabled = false;
    }
});

function formatDate(d) {
    if (!d) return '-';
    return new Date(d).toLocaleDateString() + ' ' + new Date(d).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
}
</script>
</body>
</html>
