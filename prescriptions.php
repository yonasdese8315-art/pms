<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role     = htmlspecialchars($_SESSION['role']     ?? 'staff');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        if (window.location.protocol === 'file:') window.location.href = 'http://localhost/pms/prescriptions.php';
        window.SESSION = { username: "<?= $username ?>", role: "<?= $role ?>", userId: "<?= $_SESSION['user_id'] ?? 0 ?>" };
    </script>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="prescriptions.php" class="sidebar-logo">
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
                <li><a href="prescriptions.php" class="active"><i class="fas fa-prescription-bottle-alt"></i> Prescriptions</a></li>
                <li class="nav-lab"><a href="dashboard.php#lab-section"><i class="fas fa-flask"></i> Lab Tests</a></li>
                <li><a href="#" onclick="logout();return false;" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div>
                <span>Prescriptions | <strong id="welcome-name"><?= $username ?></strong></span>
                <span id="role-label" style="margin-left:10px;font-size:.8rem;padding:3px 10px;border-radius:20px;background:#e0f2fe;color:#0369a1;"><?= ucfirst($role) ?></span>
            </div>
            <?php if (in_array($role, ['doctor'])): ?>
            <button id="btn-new-rx" onclick="openNewRx()" class="btn-primary" style="font-size:.85rem;padding:.5rem 1rem;">
                <i class="fas fa-plus"></i> New Prescription
            </button>
            <?php endif; ?>
        </div>

        <div id="rx-msg" style="display:none;" class="alert"></div>

        <!-- Lab result context banner (shown when arriving from lab table) -->
        <div id="lab-result-banner" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.9rem 1.1rem;margin-bottom:1.25rem;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                    <strong style="color:#065f46;"><i class="fas fa-flask" style="margin-right:6px;"></i>Lab Result — Read Only Reference</strong>
                    <p style="font-size:.78rem;color:#64748b;margin:.2rem 0 .4rem;">This is the lab technician's result. It cannot be changed here. Use the Notes field below to write your diagnosis.</p>
                    <pre id="lab-result-text" style="margin:.5rem 0 0;font-size:.85rem;color:#1e293b;white-space:pre-wrap;font-family:inherit;background:#e8fdf0;padding:.5rem .75rem;border-radius:6px;border-left:3px solid #22c55e;"></pre>
                </div>
                <button onclick="document.getElementById('lab-result-banner').style.display='none'"
                    style="background:none;border:none;color:#64748b;cursor:pointer;font-size:1.1rem;padding:0 0 0 1rem;">✕</button>
            </div>
        </div>

        <!-- FILTER TABS -->
        <div style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <button onclick="filterRx('all')"       id="tab-all"       class="tab-btn tab-active">All</button>
            <?php if ($role === 'doctor'): ?>
            <button onclick="filterRx('mine')"      id="tab-mine"      class="tab-btn">My Prescriptions</button>
            <?php endif; ?>
            <button onclick="filterRx('pending')"   id="tab-pending"   class="tab-btn">Pending</button>
            <button onclick="filterRx('dispensed')" id="tab-dispensed" class="tab-btn">Dispensed</button>
            <button onclick="filterRx('cancelled')" id="tab-cancelled" class="tab-btn">Cancelled</button>
        </div>

        <!-- PRESCRIPTIONS LIST -->
        <div id="rx-list">
            <div style="text-align:center;color:#94a3b8;padding:3rem;">Loading prescriptions...</div>
        </div>
    </main>
</div>

<!-- NEW PRESCRIPTION MODAL -->
<div id="rxModal" class="modal">
    <div class="modal-box" style="max-width:620px;">
        <h2><i class="fas fa-prescription-bottle-alt" style="color:#7c3aed;margin-right:8px;"></i>New Prescription</h2>
        <form id="rxForm">
            <label style="font-size:.82rem;color:var(--gray);display:block;margin-bottom:4px;">Patient *</label>
            <select name="patient_id" id="rx-patient-select" required>
                <option value="">-- Select Patient --</option>
            </select>

            <label style="font-size:.82rem;color:var(--gray);display:block;margin-top:.75rem;margin-bottom:4px;">Notes / Diagnosis</label>
            <textarea name="notes" placeholder="Diagnosis or general notes..." style="height:60px;"></textarea>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;margin-bottom:.5rem;">
                <label style="font-size:.9rem;font-weight:600;color:var(--dark);">Medicines</label>
                <button type="button" onclick="addMedRow()" style="padding:4px 12px;background:#7c3aed;color:white;border:none;border-radius:4px;cursor:pointer;font-size:.82rem;">
                    <i class="fas fa-plus"></i> Add Medicine
                </button>
            </div>

            <div id="med-rows">
                <!-- rows added dynamically -->
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn-primary full-width" style="background:#7c3aed;"><i class="fas fa-save"></i> Save Prescription</button>
                <button type="button" class="btn-cancel" onclick="closeModal('rxModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- VIEW PRESCRIPTION MODAL -->
<div id="viewRxModal" class="modal">
    <div class="modal-box" style="max-width:580px;">
        <h2><i class="fas fa-prescription-bottle-alt" style="color:#7c3aed;margin-right:8px;"></i>Prescription Details</h2>
        <div id="view-rx-content"></div>
        <div class="modal-footer" id="view-rx-actions"></div>
    </div>
</div>

<style>
.tab-btn { padding:.45rem 1rem; border:1px solid #e2e8f0; background:white; border-radius:6px; cursor:pointer; font-size:.85rem; color:#64748b; transition:all .2s; }
.tab-btn:hover { background:#f1f5f9; }
.tab-active { background:#7c3aed; color:white; border-color:#7c3aed; }
.rx-card { background:white; border-radius:10px; padding:1.25rem; margin-bottom:1rem; box-shadow:0 2px 4px rgba(0,0,0,.05); border-left:4px solid #7c3aed; }
.rx-card.dispensed { border-left-color:#22c55e; }
.rx-card.cancelled { border-left-color:#ef4444; opacity:.7; }
.rx-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:.75rem; }
.rx-title { font-weight:600; color:#1e293b; font-size:1rem; }
.rx-sub { font-size:.82rem; color:#64748b; margin-top:2px; }
.med-row { display:grid; grid-template-columns:2fr 1fr 1fr 1fr 60px 30px; gap:.5rem; margin-bottom:.5rem; align-items:center; }
.med-row input, .med-row select { margin-bottom:0; padding:.5rem; font-size:.82rem; }
.med-row-header { display:grid; grid-template-columns:2fr 1fr 1fr 1fr 60px 30px; gap:.5rem; margin-bottom:.25rem; }
.med-row-header span { font-size:.75rem; color:#64748b; font-weight:600; text-transform:uppercase; }
</style>

<script src="assets/js/app.js"></script>
<script>
function logout() { fetch('api/auth/logout.php',{method:'POST'}).then(function(){window.location.href='login.php';}).catch(function(){window.location.href='login.php';}); }

let allRx = [];
let currentFilter = 'all';

document.addEventListener('DOMContentLoaded', function() {
    applyRoleUI(window.SESSION.role, window.SESSION.username);
    loadRx();
    populateDropdowns();

    // Pre-fill from lab result link: prescriptions.php?patient_id=X&lab_result=...
    const params = new URLSearchParams(window.location.search);
    const prePatient = params.get('patient_id');
    const preResult  = params.get('lab_result');
    const preLabId   = params.get('lab_test_id');

    if (prePatient && window.SESSION.role === 'doctor') {
        // Show lab result banner so doctor can reference it while writing Rx
        if (preResult) {
            const banner = document.getElementById('lab-result-banner');
            const text   = document.getElementById('lab-result-text');
            if (banner && text) {
                text.textContent = decodeURIComponent(preResult);
                banner.style.display = '';
            }
        }

        // Wait for dropdown to populate, then open modal pre-filled
        const tryOpen = function(attempts) {
            const sel = document.getElementById('rx-patient-select');
            if (!sel) return;
            if (sel.options.length > 1) {
                // Dropdown is populated — pre-select patient only, notes stays empty for doctor
                sel.value = prePatient;
                openNewRx();
                setTimeout(function() {
                    document.getElementById('rx-patient-select').value = prePatient;
                    // Notes field intentionally left empty — doctor writes their own diagnosis
                    // The lab result is shown in the banner above for reference only
                }, 50);
            } else if (attempts > 0) {
                setTimeout(function() { tryOpen(attempts - 1); }, 200);
            }
        };
        tryOpen(15);
    }
});

function loadRx() {
    fetch('api/prescriptions/get_prescriptions.php')
        .then(r => r.json())
        .then(function(data) {
            allRx = Array.isArray(data) ? data : [];
            // Doctors always default to their own prescriptions tab
            if (window.SESSION.role === 'doctor' && currentFilter === 'all') {
                filterRx('mine');
            } else {
                renderRx(currentFilter);
            }
        })
        .catch(function() {
            document.getElementById('rx-list').innerHTML = '<div style="text-align:center;color:red;padding:2rem;">Error loading prescriptions</div>';
        });
}

function filterRx(status) {
    currentFilter = status;
    document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('tab-active'); });
    const activeTab = document.getElementById('tab-' + status);
    if (activeTab) activeTab.classList.add('tab-active');
    renderRx(status);
}

function renderRx(status) {
    const list = document.getElementById('rx-list');
    let filtered;
    if (status === 'all') {
        filtered = allRx;
    } else if (status === 'mine') {
        // Show only prescriptions written by the logged-in doctor
        // Compare by doctor_name matching the session username (full_name stored as doctor_name)
        filtered = allRx.filter(function(r){
            return r.doctor_id && String(r.doctor_id) === String(window.SESSION.userId);
        });
    } else {
        filtered = allRx.filter(function(r){ return r.status === status; });
    }

    if (!filtered.length) {
        list.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:3rem;background:white;border-radius:10px;">No prescriptions found.</div>';
        return;
    }

    list.innerHTML = '';
    filtered.forEach(function(rx) {
        const sc = rx.status === 'dispensed' ? '#22c55e' : rx.status === 'cancelled' ? '#ef4444' : '#f59e0b';
        const itemList = (rx.items || []).map(function(i) {
            return `<span style="display:inline-block;background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:.78rem;margin:2px;">${i.medicine_name} ${i.dosage||''}</span>`;
        }).join('');

        list.innerHTML += `
        <div class="rx-card ${rx.status}">
            <div class="rx-header">
                <div>
                    <div class="rx-title"><i class="fas fa-user" style="color:#7c3aed;margin-right:6px;"></i>${rx.patient_name || 'N/A'}</div>
                    <div class="rx-sub">Dr. ${rx.doctor_name || 'N/A'} &nbsp;·&nbsp; ${formatDate(rx.created_at)}</div>
                    ${rx.notes ? `<div class="rx-sub" style="margin-top:4px;font-style:italic;">"${rx.notes}"</div>` : ''}
                </div>
                <span style="background:${sc}20;color:${sc};padding:3px 10px;border-radius:20px;font-size:.78rem;font-weight:600;">${rx.status}</span>
            </div>
            <div style="margin-bottom:.75rem;">${itemList || '<span style="color:#94a3b8;font-size:.82rem;">No medicines listed</span>'}</div>
            <div style="display:flex;gap:.5rem;">
                <button onclick="viewRx(${rx.id})" style="padding:4px 12px;background:#e0f2fe;color:#0369a1;border:none;border-radius:4px;cursor:pointer;font-size:.8rem;">
                    <i class="fas fa-eye"></i> View
                </button>
                ${rx.status === 'pending' && (window.SESSION.role === 'doctor' || window.SESSION.role === 'admin') ? `
                <button onclick="cancelRx(${rx.id})" style="padding:4px 12px;background:#fee2e2;color:#991b1b;border:none;border-radius:4px;cursor:pointer;font-size:.8rem;">
                    <i class="fas fa-times"></i> Cancel
                </button>` : ''}
            </div>
        </div>`;
    });
}

function viewRx(id) {
    const rx = allRx.find(function(r){ return r.id == id; });
    if (!rx) return;
    const items = (rx.items || []).map(function(i, idx) {
        return `<tr>
            <td>${idx+1}</td>
            <td><strong>${i.medicine_name}</strong></td>
            <td>${i.dosage||'-'}</td>
            <td>${i.frequency||'-'}</td>
            <td>${i.duration||'-'}</td>
            <td>${i.quantity}</td>
        </tr>`;
    }).join('');

    document.getElementById('view-rx-content').innerHTML = `
        <div style="background:#f8fafc;border-radius:8px;padding:1rem;margin-bottom:1rem;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;font-size:.88rem;">
                <div><span style="color:#64748b;">Patient:</span> <strong>${rx.patient_name||'N/A'}</strong></div>
                <div><span style="color:#64748b;">Doctor:</span> <strong>${rx.doctor_name||'N/A'}</strong></div>
                <div><span style="color:#64748b;">Date:</span> ${formatDate(rx.created_at)}</div>
                <div><span style="color:#64748b;">Status:</span> <strong>${rx.status}</strong></div>
                ${rx.dispensed_at ? `<div><span style="color:#64748b;">Dispensed:</span> ${formatDate(rx.dispensed_at)}</div>` : ''}
                ${rx.dispensed_by_name ? `<div><span style="color:#64748b;">By:</span> ${rx.dispensed_by_name}</div>` : ''}
            </div>
            ${rx.notes ? `<div style="margin-top:.5rem;font-size:.88rem;"><span style="color:#64748b;">Notes:</span> ${rx.notes}</div>` : ''}
        </div>
        <table class="data-table" style="margin-top:0;">
            <thead><tr><th>#</th><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Qty</th></tr></thead>
            <tbody>${items || '<tr><td colspan="6" style="text-align:center;color:#94a3b8;">No medicines</td></tr>'}</tbody>
        </table>`;

    const actions = document.getElementById('view-rx-actions');
    actions.innerHTML = '';
    if (rx.status === 'pending' && (window.SESSION.role === 'doctor' || window.SESSION.role === 'admin')) {
        actions.innerHTML += `<button onclick="cancelRx(${rx.id});closeModal('viewRxModal');" class="btn-primary full-width" style="background:#ef4444;"><i class="fas fa-times"></i> Cancel Prescription</button>`;
    }
    actions.innerHTML += `<button type="button" class="btn-cancel" onclick="closeModal('viewRxModal')">Close</button>`;
    openModal('viewRxModal');
}

function dispenseRx(id) {
    if (!confirm('Mark this prescription as dispensed and deduct stock?')) return;
    const fd = new FormData(); fd.append('id', id);
    fetch('api/prescriptions/dispense_prescription.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') { showToast('Prescription dispensed!', 'success'); loadRx(); }
            else showToast('Error: ' + data.message, 'error');
        });
}

function cancelRx(id) {
    if (!confirm('Cancel this prescription?')) return;
    const fd = new FormData(); fd.append('id', id); fd.append('status', 'cancelled');
    fetch('api/prescriptions/update_status.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') { showToast('Prescription cancelled.', 'success'); loadRx(); }
            else showToast('Error: ' + data.message, 'error');
        });
}

let medRowCount = 0;
function addMedRow() {
    medRowCount++;
    const rows = document.getElementById('med-rows');
    if (medRowCount === 1) {
        rows.innerHTML = `<div class="med-row-header">
            <span>Medicine Name</span><span>Dosage</span><span>Frequency</span><span>Duration</span><span>Qty</span><span></span>
        </div>`;
    }
    rows.innerHTML += `<div class="med-row" id="med-row-${medRowCount}">
        <input type="text" name="medicines[${medRowCount}][name]" placeholder="e.g. Paracetamol 500mg" required>
        <input type="text" name="medicines[${medRowCount}][dosage]" placeholder="e.g. 1 tablet">
        <input type="text" name="medicines[${medRowCount}][frequency]" placeholder="e.g. 3x daily">
        <input type="text" name="medicines[${medRowCount}][duration]" placeholder="e.g. 5 days">
        <input type="number" name="medicines[${medRowCount}][quantity]" value="1" min="1" style="width:60px;">
        <button type="button" onclick="document.getElementById('med-row-${medRowCount}').remove()" style="background:#fee2e2;color:#991b1b;border:none;border-radius:4px;cursor:pointer;padding:4px 6px;">✕</button>
    </div>`;
}

function openNewRx() {
    document.getElementById('rxForm').reset();
    document.getElementById('med-rows').innerHTML = '';
    medRowCount = 0;
    addMedRow();
    openModal('rxModal');
}

document.getElementById('rxForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled = true;

    // Build medicines array from form
    const formData = new FormData(this);
    const medicines = [];
    const rows = document.querySelectorAll('#med-rows .med-row');
    rows.forEach(function(row) {
        const inputs = row.querySelectorAll('input');
        if (inputs[0] && inputs[0].value.trim()) {
            medicines.push({
                name:      inputs[0].value.trim(),
                dosage:    inputs[1] ? inputs[1].value.trim() : '',
                frequency: inputs[2] ? inputs[2].value.trim() : '',
                duration:  inputs[3] ? inputs[3].value.trim() : '',
                quantity:  inputs[4] ? parseInt(inputs[4].value) || 1 : 1
            });
        }
    });

    if (!medicines.length) {
        showToast('Add at least one medicine.', 'error');
        btn.innerHTML = '<i class="fas fa-save"></i> Save Prescription';
        btn.disabled = false;
        return;
    }

    const payload = new FormData();
    payload.append('patient_id', formData.get('patient_id'));
    payload.append('notes', formData.get('notes') || '');

    // Pass lab_test_id if doctor arrived from lab result link
    const urlParams  = new URLSearchParams(window.location.search);
    const preLabId   = urlParams.get('lab_test_id');
    if (preLabId) payload.append('lab_test_id', preLabId);

    medicines.forEach(function(m, i) {
        Object.keys(m).forEach(function(k) { payload.append('medicines[' + i + '][' + k + ']', m[k]); });
    });

    try {
        const res  = await fetch('api/prescriptions/add_prescription.php', { method:'POST', body:payload });
        const data = await res.json();
        if (data.status === 'success') {
            closeModal('rxModal');
            showToast('Prescription saved!', 'success');
            loadRx();
            // After saving, switch doctor back to "My Prescriptions" tab
            if (window.SESSION.role === 'doctor') {
                setTimeout(function(){ filterRx('mine'); }, 300);
            }
            // Clear lab result banner and URL params after saving
            document.getElementById('lab-result-banner').style.display = 'none';
            if (window.history.replaceState) {
                window.history.replaceState({}, '', 'prescriptions.php');
            }
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    } catch(err) {
        showToast('Network error.', 'error');
    } finally {
        btn.innerHTML = '<i class="fas fa-save"></i> Save Prescription';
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
