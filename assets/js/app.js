// ============================================================
// CareStream PMS - Main Application JS
// ============================================================

// ===== LOGOUT =====
function logout() {
    fetch('api/auth/logout.php', { method: 'POST' })
        .then(function() { window.location.href = 'login.php'; })
        .catch(function() { window.location.href = 'login.php'; });
}

// ===== MODAL HELPERS (global scope) =====
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'block';
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal')) e.target.style.display = 'none';
});

// ===== ROLE PERMISSIONS =====
// Must match config/roles.php exactly
const ROLE_ACCESS = {
    admin: {
        // Admin lives in admin.php — not dashboard.php
        // On dashboard they can only view (no add/write actions)
        nav:     [],
        canAdd:  [],
        canWrite:[],
        canView: ['patients','appointments','emergency','records','prescriptions','pharmacy','billing','rooms','lab']
    },
    doctor: {
        // Doctor: view patients (no add), book appointments, update appointment status,
        // view emergency (no register), write records/prescriptions, request/view lab. NO pharmacy nav.
        nav:     ['patients','appointments','emergency','records','prescriptions','lab'],
        canAdd:  ['appointments','records','prescriptions','lab'],
        canWrite:['records.add','records.update','prescriptions.add','prescriptions.update','lab.request','update_appointments'],
        canView: ['patients','emergency','lab','rooms']
        // pharmacy intentionally excluded — doctor does not manage medicines
    },
    receptionist: {
        // Receptionist: ADD patients (register at front desk), VIEW appointments,
        // confirm patient requests, cancel/extend appointments,
        // emergency register+discharge, billing, assign rooms
        nav:     ['patients','appointments','emergency','billing','rooms'],
        canAdd:  ['patients','emergency','billing','appointments'],
        canWrite:['billing.create','billing.mark_paid','emergency.discharge','rooms.assign',
                  'appointments.confirm','appointments.cancel','appointments.extend',
                  'edit_patients'],
        canView: ['rooms']
    },
    pharmacist: {
        nav:     ['prescriptions','pharmacy'],
        canAdd:  ['pharmacy'],
        canWrite:['pharmacy.add','pharmacy.update_stock','prescriptions.dispense'],
        canView: ['prescriptions']
    },
    lab_technician: {
        nav:     ['lab'],
        canAdd:  ['lab'],
        canWrite:['lab.upload','lab.update_status'],
        canView: ['patients']
    },
    patient: {
        // Patient: view only — appointments set by doctor, billing view, complaints
        nav:     [],
        canAdd:  [],
        canWrite:[],
        canView: ['patient.own_appointments','patient.own_billing','patient.own_complaints']
    }
};

function canDo(permission) {
    const role = currentUser.role || 'receptionist';
    const access = ROLE_ACCESS[role];
    if (!access) return false;
    return access.canWrite && access.canWrite.includes(permission);
}

function canView(section) {
    const role = currentUser.role || 'receptionist';
    const access = ROLE_ACCESS[role];
    if (!access) return false;
    return (access.nav && access.nav.includes(section)) || (access.canView && access.canView.includes(section));
}

// ===== CURRENT USER (set after session fetch) =====
let currentUser = { role: 'receptionist', username: 'User', user_id: null };

// ===== INIT =====
document.addEventListener('DOMContentLoaded', function () {

    // Session — use window.SESSION if available (injected by PHP), otherwise fetch
    if (window.SESSION) {
        currentUser = window.SESSION;
        applyRoleUI(window.SESSION.role, window.SESSION.username);
        initPage();
    } else {
        fetch('api/auth/session.php')
            .then(r => r.json())
            .then(function(s) {
                if (!s.loggedIn) { window.location.href = 'login.php'; return; }
                currentUser = s;
                applyRoleUI(s.role, s.username);
                initPage();
            })
            .catch(function() { initPage(); });
    }

    // Add Room form
    const roomForm = document.getElementById('roomForm');
    if (roomForm) {
        roomForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/rooms/add_room.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('roomModal');
                    roomForm.reset();
                    showToast('Room added successfully!', 'success');
                    loadRooms();
                    loadStatCounts();
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-save"></i> Save Room';
                btn.disabled = false;
            }
        });
    }

    // Update Room form
    const updateRoomForm = document.getElementById('updateRoomForm');
    if (updateRoomForm) {
        updateRoomForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/rooms/update_room.php', { method:'POST', body:new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('updateRoomModal');
                    showToast('Room updated!', 'success');
                    loadRooms();
                    loadStatCounts();
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-save"></i> Update Room';
                btn.disabled = false;
            }
        });
    }
});

// ===== APPLY ROLE-BASED UI =====
function applyRoleUI(role, username) {
    ['welcome-name','welcome-user'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) el.textContent = username;
    });

    const access = ROLE_ACCESS[role] || { nav:[], canAdd:[], canWrite:[], canView:[] };
    const navSections = access.nav || [];

    // --- Sidebar nav visibility ---
    const navMap = {
        'nav-patients':     'patients',
        'nav-appointments': 'appointments',
        'nav-emergency':    'emergency',
        'nav-pharmacy':     'pharmacy',
        'nav-billing':      'billing',
        'nav-rooms':        'rooms',
        'nav-admin':        'staff',
        'nav-records':      'records',
        'nav-prescriptions':'prescriptions',
        'nav-lab':          'lab'
    };
    Object.keys(navMap).forEach(function(cls) {
        const section = navMap[cls];
        const visible = navSections.includes(section) || (access.canView && access.canView.includes(section));
        document.querySelectorAll('.' + cls).forEach(function(el) {
            el.style.display = visible ? '' : 'none';
        });
    });

    // Admin Panel link — only visible to admin role
    document.querySelectorAll('.nav-admin').forEach(function(el) {
        el.style.display = (role === 'admin') ? '' : 'none';
    });

    // --- Role badge colours for new roles ---
    const badge = document.getElementById('role-badge');
    if (badge) {
        const colors = {
            admin:'#7c3aed', doctor:'#0369a1', receptionist:'#065f46',
            pharmacist:'#92400e', lab_technician:'#0f766e', patient:'#0891b2'
        };
        const labels = {
            admin:'Administrator', doctor:'Doctor', receptionist:'Receptionist',
            pharmacist:'Pharmacist', lab_technician:'Lab Technician', patient:'Patient'
        };
        badge.textContent = labels[role] || role;
        badge.style.cssText = `display:inline-block;padding:2px 10px;border-radius:20px;font-size:.72rem;font-weight:600;margin-top:6px;background:${colors[role]||'#374151'};color:white;`;
    }

    // Role label in top header
    const roleLabel = document.getElementById('role-label');
    if (roleLabel) {
        const labels = {
            admin:'Administrator', doctor:'Doctor', receptionist:'Receptionist',
            pharmacist:'Pharmacist', lab_technician:'Lab Technician', patient:'Patient'
        };
        roleLabel.textContent = labels[role] || role;
    }

    // --- Action buttons ---
    // Export CSV — receptionist only (administrative reporting, not clinical)
    const btnExport = document.getElementById('btn-export-csv');
    if (btnExport) btnExport.style.display = (role === 'receptionist') ? '' : 'none';

    // Add Patient button — receptionist only
    const btnAddPatient = document.getElementById('btn-add-patient');
    if (btnAddPatient) btnAddPatient.style.display = (role === 'receptionist') ? '' : 'none';

    // Reports link — receptionist only
    const navReports = document.getElementById('nav-reports-link');
    if (navReports) navReports.style.display = (role === 'receptionist') ? '' : 'none';

    // Emergency register button — receptionist only (doctor views emergency, does not register)
    const btnEmergency = document.getElementById('btn-emergency-register');
    if (btnEmergency) btnEmergency.style.display = (access.canAdd||[]).includes('emergency') ? '' : 'none';

    // Book Appointment button — doctor + receptionist (receptionist books on behalf of patient)
    const btnAppt = document.getElementById('btn-book-appt');
    if (btnAppt) btnAppt.style.display = (access.canAdd||[]).includes('appointments') ? '' : 'none';
    const btnApptSection = document.getElementById('btn-book-appt-section');
    if (btnApptSection) btnApptSection.style.display = (access.canAdd||[]).includes('appointments') ? '' : 'none';

    // Show doctor selector in Book Appointment modal for receptionist
    const apptDoctorRow = document.getElementById('appt-doctor-row');
    const apptDoctorSel = document.getElementById('appt-doctor-select');
    if (apptDoctorRow) {
        if (role === 'receptionist') {
            apptDoctorRow.style.display = '';
            if (apptDoctorSel) apptDoctorSel.required = true;
            // Populate doctor dropdown
            fetch('api/users/get_doctors.php')
                .then(r => r.json())
                .then(function(data) {
                    if (!apptDoctorSel) return;
                    apptDoctorSel.innerHTML = '<option value="">-- Select Doctor --</option>';
                    (data.doctors || []).forEach(function(d) {
                        apptDoctorSel.innerHTML += `<option value="${d.id}">${d.full_name}</option>`;
                    });
                })
                .catch(function() {});
        } else {
            apptDoctorRow.style.display = 'none';
            if (apptDoctorSel) apptDoctorSel.required = false;
        }
    }

    // Add Room button — rooms.manage (admin only)
    const btnRoom = document.getElementById('btn-add-room');
    if (btnRoom) btnRoom.style.display = (access.canWrite||[]).includes('rooms.manage') ? '' : 'none';

    // New Prescription button — prescriptions.add (doctor only)
    const btnRx = document.getElementById('btn-new-rx');
    if (btnRx) btnRx.style.display = (access.canWrite||[]).includes('prescriptions.add') ? '' : 'none';

    // New Visit Entry button on patient_details — records.add (doctor only)
    const btnVisit = document.getElementById('btn-new-visit');
    if (btnVisit) btnVisit.style.display = (access.canWrite||[]).includes('records.add') ? '' : 'none';

    // Staff section — only admin
    const staffSection = document.getElementById('staff-form-section');
    if (staffSection) staffSection.style.display = (access.canWrite||[]).includes('staff.manage') ? '' : 'none';
}

// ===== INIT PAGE DATA =====
function initPage() {
    if (document.getElementById('patient-table-body'))    loadPatientTable();
    if (document.getElementById('recent-patients-body'))  loadRecentPatients();
    if (document.getElementById('appointment-table-body')) loadAppointments();
    if (document.getElementById('upcoming-appointments-body')) loadUpcomingAppointments();
    if (document.getElementById('room-grid'))             loadRooms();
    if (document.getElementById('recent-records-body'))   loadRecentMedicalRecords();
    if (document.getElementById('lab-tests-body'))        loadLabTests();
    if (document.getElementById('emergency-feed'))        { loadEmergencyFeed(); setInterval(loadEmergencyFeed, 60000); }
    if (document.getElementById('stat-patients'))         loadStatCounts();
    // Load pending requests for receptionist
    if (document.getElementById('pending-requests-list') && currentUser.role === 'receptionist') {
        loadPendingRequests();
        setInterval(loadPendingRequests, 60000); // auto-refresh every minute
    }
    populateDropdowns();
}

// ===== PATIENTS =====
function loadRecentPatients() {
    const tbody = document.getElementById('recent-patients-body');
    if (!tbody) return;
    fetch('api/patients/get_patients.php?limit=5')
        .then(r => r.json())
        .then(function(data) {
            tbody.innerHTML = '';
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:#94a3b8;padding:1.5rem;">No patients yet</td></tr>';
                return;
            }
            data.forEach(function(p) {
                tbody.innerHTML += `<tr>
                    <td>${p.id}</td>
                    <td><a href="patient_details.html?id=${p.id}">${p.name}</a></td>
                    <td>${p.gender}</td>
                </tr>`;
            });
        })
        .catch(function() { tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:red;">Error</td></tr>'; });
}

// Store patients for client-side search
let _allPatients = [];

function loadPatientTable() {
    const tbody = document.getElementById('patient-table-body');
    if (!tbody) return;
    fetch('api/patients/get_patients.php')
        .then(r => r.json())
        .then(function(data) {
            _allPatients = Array.isArray(data) ? data : [];
            renderPatientTable(_allPatients);
        })
        .catch(function() { tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:red;">Error loading patients</td></tr>'; });
}

function renderPatientTable(data) {
    const tbody = document.getElementById('patient-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!data.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:1.5rem;">No patients found.</td></tr>';
        return;
    }
    const canEdit = canDo('edit_patients');
    data.forEach(function(p) {
        const age = p.dob ? Math.floor((Date.now() - new Date(p.dob)) / 31557600000) : '-';
        const editBtn = canEdit
            ? `<button class="btn-view" style="background:#f59e0b;margin-left:4px;"
                onclick="editPatient(${p.id},'${(p.name||'').replace(/'/g,"\\'")}','${p.dob||''}','${p.gender||''}','${(p.phone||'').replace(/'/g,"\\'")}','${p.blood_group||''}','${(p.address||'').replace(/'/g,"\\'")}')">
                <i class="fas fa-edit"></i> Edit</button>`
            : '';
        tbody.innerHTML += `<tr data-name="${(p.name||'').toLowerCase()}" data-phone="${p.phone||''}">
            <td>${p.id}</td>
            <td><a href="patient_details.html?id=${p.id}">${p.name}</a></td>
            <td>${age}</td>
            <td>${p.gender}</td>
            <td>${p.phone || '-'}</td>
            <td>${p.blood_group || '-'}</td>
            <td>
                <a href="patient_details.html?id=${p.id}" class="btn-view">View</a>
                ${editBtn}
            </td>
        </tr>`;
    });
}

function filterPatients() {
    const q = (document.getElementById('patient-search').value || '').toLowerCase().trim();
    if (!q) { renderPatientTable(_allPatients); return; }
    const filtered = _allPatients.filter(function(p) {
        return (p.name||'').toLowerCase().includes(q) || (p.phone||'').includes(q);
    });
    renderPatientTable(filtered);
}

function editPatient(id, name, dob, gender, phone, blood_group, address) {
    document.getElementById('edit-patient-id').value    = id;
    document.getElementById('edit-patient-name').value  = name;
    document.getElementById('edit-patient-dob').value   = dob;
    document.getElementById('edit-patient-gender').value = gender;
    document.getElementById('edit-patient-phone').value = phone;
    document.getElementById('edit-patient-blood').value = blood_group;
    document.getElementById('edit-patient-address').value = address;
    openModal('editPatientModal');
}

// Edit Patient form submit
document.addEventListener('DOMContentLoaded', function() {
    const editForm = document.getElementById('editPatientForm');
    if (editForm) {
        editForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(editForm);
            try {
                const res = await fetch('api/patients/update_patient.php', { method:'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    showToast('Patient updated successfully', 'success');
                    closeModal('editPatientModal');
                    loadPatientTable();
                } else {
                    showToast(json.error || 'Update failed', 'error');
                }
            } catch(err) {
                showToast('Network error', 'error');
            }
        });
    }
});

// ===== APPOINTMENTS =====
function loadAppointments() {
    const tbody = document.getElementById('appointment-table-body');
    if (!tbody) return;
    fetch('api/appointments/get_appointment.php')
        .then(r => r.json())
        .then(function(data) {
            tbody.innerHTML = '';
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:1.5rem;">No appointments yet</td></tr>';
                return;
            }
            const role = (currentUser && currentUser.role) ? currentUser.role : (window.SESSION ? window.SESSION.role : '');
            const statusColors = {
                pending:'#f59e0b', scheduled:'#3b82f6', confirmed:'#3b82f6',
                completed:'#22c55e', cancelled:'#94a3b8'
            };
            const statusLabels = {
                pending:'Pending', scheduled:'Scheduled', confirmed:'Scheduled',
                completed:'Completed', cancelled:'Cancelled'
            };
            data.forEach(function(a) {
                const sc = statusColors[a.status] || '#94a3b8';
                const sl = statusLabels[a.status] || a.status;
                let actionBtns = ''; // action buttons only (no View — rendered separately)

                // Normalise — treat legacy 'confirmed' as 'scheduled'
                const apptStatus = (a.status === 'confirmed') ? 'scheduled' : a.status;

                // Complete button — doctor only, scheduled appointments they are assigned to
                if (role === 'doctor' && apptStatus === 'scheduled') {
                    const myId = String(currentUser.user_id || window.SESSION.user_id || 0);
                    if (myId !== '0' && String(a.doctor_id) === myId) {
                        actionBtns += `
                        <button class="appt-btn appt-btn-complete"
                            onclick="updateAppointmentStatus(${a.id},'completed')">
                            <i class="fas fa-check-circle"></i> Complete</button>`;
                    }
                }

                // 6-hour cutoff — applies to doctors only, NOT receptionist
                const apptMs       = new Date(a.appointment_date).getTime();
                const withinCutoff = Date.now() >= (apptMs - 6 * 60 * 60 * 1000);

                // requested_by must be an exact match — never fall back to another role
                const requestedBy  = a.requested_by || 'receptionist';
                const isActiveAppt = (apptStatus === 'pending' || apptStatus === 'scheduled');

                // Ownership rules:
                // Doctor       → requested_by MUST be 'doctor' AND doctor_id MUST match session user
                // Receptionist → requested_by MUST be 'receptionist'
                // Patient-booked appointments are NEVER editable by doctor or receptionist
                let isMine = false;
                if (role === 'doctor') {
                    const myId = String(currentUser.user_id || window.SESSION.user_id || 0);
                    isMine = requestedBy === 'doctor' &&
                             myId !== '0' &&
                             String(a.doctor_id) === myId;
                } else if (role === 'receptionist') {
                    isMine = requestedBy === 'receptionist';
                }

                // Receptionist: no time restriction. Doctor: 6-hour lock applies.
                const canAct = isActiveAppt && isMine && (role === 'receptionist' ? true : !withinCutoff);

                if (canAct) {
                    actionBtns += `
                        <button class="appt-btn appt-btn-reschedule"
                            onclick="openExtendModal(${a.id})">
                            <i class="fas fa-calendar-alt"></i> Reschedule</button>`;
                    actionBtns += `
                        <button class="appt-btn appt-btn-cancel"
                            onclick="openCancelModal(${a.id})">
                            <i class="fas fa-times-circle"></i> Cancel</button>`;
                }

                // Show locked badge for doctor on appointments they own but are within 6-hour window
                if (withinCutoff && isActiveAppt && isMine && role === 'doctor') {
                    actionBtns += `<span class="appt-locked-badge" title="Cannot modify within 6 hours of appointment time">
                        <i class="fas fa-lock"></i> Locked</span>`;
                }

                // Show cancel/extend reason as tooltip if present — escape for HTML attribute
                let reasonHint = '';
                if (a.cancel_reason) reasonHint = ` title="Cancelled: ${(a.cancel_reason||'').replace(/"/g,'&quot;')}"`;
                else if (a.extend_reason) reasonHint = ` title="Rescheduled: ${(a.extend_reason||'').replace(/"/g,'&quot;')}"`;

                // Safe View link — always works, patient name is also a link
                const viewHref = `patient_details.html?id=${a.patient_id}`;

                tbody.innerHTML += `<tr${reasonHint}>
                    <td>${formatDate(a.appointment_date)}</td>
                    <td><a href="${viewHref}" style="color:#0891b2;font-weight:600;">${a.patient_name||'N/A'}</a></td>
                    <td>${a.doctor_name||'-'}</td>
                    <td>${a.reason||'-'}</td>
                    <td><span class="status-badge" style="background:${sc}20;color:${sc};">${sl}</span></td>
                    <td>
                        <a href="${viewHref}" class="btn-view"><i class="fas fa-eye"></i> View</a>
                        ${actionBtns}
                    </td>
                </tr>`;
            });
        })
        .catch(function() { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:red;">Error</td></tr>'; });
}

// ===== CANCEL APPOINTMENT MODAL =====
function openCancelModal(apptId) {
    const form = document.getElementById('cancelApptForm');
    if (!form) { showToast('Cancel modal not found on this page.', 'error'); return; }
    document.getElementById('cancel-appt-id').value = apptId;
    document.getElementById('cancel-reason-text').value = '';
    openModal('cancelApptModal');
}

document.addEventListener('DOMContentLoaded', function() {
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
                    loadAppointments();
                } else {
                    showToast(data.message || 'Cancel failed.', 'error');
                }
            } catch(err) { showToast('Network error.', 'error'); }
            finally { btn.innerHTML = '<i class="fas fa-times"></i> Confirm Cancellation'; btn.disabled = false; }
        });
    }
});

// ===== RESCHEDULE APPOINTMENT MODAL =====
function openExtendModal(apptId) {
    const form = document.getElementById('extendApptForm');
    if (!form) { showToast('Reschedule modal not found on this page.', 'error'); return; }
    document.getElementById('extend-appt-id').value = apptId;
    document.getElementById('extend-new-date').value = '';
    document.getElementById('extend-reason-text').value = '';
    openModal('extendApptModal');
}

document.addEventListener('DOMContentLoaded', function() {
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
                    showToast('Appointment rescheduled.', 'success');
                    loadAppointments();
                } else {
                    showToast(data.message || 'Reschedule failed.', 'error');
                }
            } catch(err) { showToast('Network error.', 'error'); }
            finally { btn.innerHTML = '<i class="fas fa-calendar-check"></i> Reschedule'; btn.disabled = false; }
        });
    }
});

async function updateAppointmentStatus(id, status) {
    const label = status === 'completed' ? 'complete' : 'cancel';
    if (!confirm(`Mark this appointment as ${label}?`)) return;
    try {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('status', status);
        const res  = await fetch('api/appointments/update_status.php', { method:'POST', body: fd });
        const json = await res.json();
        if (json.success) {
            showToast(`Appointment marked as ${status}`, 'success');
            loadAppointments();
        } else {
            showToast(json.error || 'Update failed', 'error');
        }
    } catch(err) {
        showToast('Network error', 'error');
    }
}

function loadUpcomingAppointments() {
    const tbody = document.getElementById('upcoming-appointments-body');
    if (!tbody) return;
    fetch('api/appointments/get_appointment.php')
        .then(r => r.json())
        .then(function(data) {
            tbody.innerHTML = '';
            const list = Array.isArray(data) ? data.slice(0,5) : [];
            if (!list.length) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:#94a3b8;padding:1.5rem;">No upcoming visits</td></tr>';
                return;
            }
            list.forEach(function(a) {
                tbody.innerHTML += `<tr>
                    <td>${formatDate(a.appointment_date)}</td>
                    <td>${a.patient_name||'N/A'}</td>
                    <td><span class="status-badge">${a.status}</span></td>
                </tr>`;
            });
        })
        .catch(function() { tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:red;">Error</td></tr>'; });
}

// ===== MEDICAL RECORDS (dashboard recent) =====
function loadRecentMedicalRecords() {
    const tbody = document.getElementById('recent-records-body');
    if (!tbody) return;
    fetch('api/patients/get_medical_records.php?limit=5')
        .then(r => r.json())
        .then(function(data) {
            tbody.innerHTML = '';
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:1.5rem;">No records yet</td></tr>';
                return;
            }
            data.forEach(function(r) {
                tbody.innerHTML += `<tr>
                    <td><a href="patient_details.html?id=${r.patient_id}">${r.patient_name||'N/A'}</a></td>
                    <td>${r.diagnosis||'-'}</td>
                    <td>${r.doctor_name||'N/A'}</td>
                    <td>${formatDate(r.visit_date)}</td>
                </tr>`;
            });
        })
        .catch(function() { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:red;">Error</td></tr>'; });
}

// ===== LAB TESTS (doctor view + request) =====
function loadLabTests() {
    const tbody = document.getElementById('lab-tests-body');
    if (!tbody) return;
    fetch('api/lab/get_tests.php')
        .then(r => r.json())
        .then(function(data) {
            tbody.innerHTML = '';
            if (!Array.isArray(data) || !data.length) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:1.5rem;">No lab tests requested yet.</td></tr>';
                return;
            }
            const statusColors = { requested:'#f59e0b', in_progress:'#3b82f6', completed:'#22c55e', cancelled:'#94a3b8' };
            const statusLabels = { requested:'Requested', in_progress:'In Progress', completed:'Completed', cancelled:'Cancelled' };
            data.forEach(function(t) {
                const sc = statusColors[t.status] || '#94a3b8';
                const sl = statusLabels[t.status] || t.status;

                // Result cell — show full result with expand toggle, or pending
                let resultCell = '<span style="color:#94a3b8;font-size:.8rem;">Pending</span>';
                if (t.result) {
                    const short = t.result.length > 50 ? t.result.substring(0, 50) + '…' : t.result;
                    resultCell = `
                        <span id="res-short-${t.id}" style="color:#065f46;font-size:.8rem;">
                            <i class="fas fa-file-medical" style="color:#0f766e;"></i> ${short}
                            ${t.result.length > 50 ? `<a href="#" onclick="toggleResult(${t.id});return false;" style="color:#0f766e;font-size:.75rem;margin-left:4px;">more</a>` : ''}
                        </span>
                        <span id="res-full-${t.id}" style="display:none;color:#065f46;font-size:.8rem;white-space:pre-wrap;">
                            <i class="fas fa-file-medical" style="color:#0f766e;"></i> ${t.result}
                            <a href="#" onclick="toggleResult(${t.id});return false;" style="color:#0f766e;font-size:.75rem;margin-left:4px;">less</a>
                        </span>`;
                }

                // Action: Write Prescription button for completed tests
                // Disabled if prescription already written OR medicine already dispensed
                const hasRx       = t.prescription_written == 1 || t.prescription_written === true;
                const rxBtn = (t.status === 'completed')
                    ? hasRx
                        ? `<span style="font-size:.75rem;color:#22c55e;margin-top:4px;display:inline-block;">
                               <i class="fas fa-check-circle"></i> Rx Written
                           </span>`
                        : `<a href="prescriptions.php?patient_id=${t.patient_id}&lab_test_id=${t.id}&lab_result=${encodeURIComponent(t.result||'')}"
                              class="btn-view" style="background:#7c3aed;font-size:.75rem;margin-top:4px;display:inline-block;">
                              <i class="fas fa-prescription-bottle-alt"></i> Write Rx
                           </a>`
                    : '';

                tbody.innerHTML += `<tr>
                    <td>#${t.id}</td>
                    <td><a href="patient_details.html?id=${t.patient_id}">${t.patient_name||'N/A'}</a></td>
                    <td><strong>${t.test_name}</strong></td>
                    <td style="font-size:.8rem;color:#64748b;max-width:140px;">${t.notes||'-'}</td>
                    <td>${formatDate(t.requested_at)}</td>
                    <td><span style="background:${sc}20;color:${sc};padding:2px 8px;border-radius:20px;font-size:.75rem;font-weight:600;">${sl}</span></td>
                    <td>${resultCell}${rxBtn}</td>
                </tr>`;
            });
        })
        .catch(function() {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:red;">Error loading lab tests</td></tr>';
        });
}

function toggleResult(id) {
    const s = document.getElementById('res-short-' + id);
    const f = document.getElementById('res-full-'  + id);
    if (!s || !f) return;
    const isHidden = f.style.display === 'none';
    s.style.display = isHidden ? 'none' : '';
    f.style.display = isHidden ? '' : 'none';
}

// Lab request form submit
document.addEventListener('DOMContentLoaded', function() {
    const labForm = document.getElementById('labRequestForm');
    if (labForm) {
        // Populate patient dropdown when modal opens
        document.getElementById('labRequestModal').addEventListener('click', function(e) {
            if (e.target === this) return; // handled by global modal close
        });

        labForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            btn.disabled = true;
            try {
                const res  = await fetch('api/lab/request_test.php', { method:'POST', body: new FormData(this) });
                const data = await res.json();
                if (data.status === 'success') {
                    closeModal('labRequestModal');
                    labForm.reset();
                    showToast('Lab test requested successfully. The technician has been notified.', 'success');
                    loadLabTests();
                    // Scroll to lab section so doctor can see their new request
                    const labSection = document.getElementById('lab-section');
                    if (labSection) {
                        setTimeout(function() {
                            labSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }, 400);
                    }
                } else {
                    showToast(data.message || 'Request failed', 'error');
                }
            } catch(err) {
                showToast('Network error', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send to Lab';
                btn.disabled = false;
            }
        });
    }
});

// ===== ROOMS =====
function loadRooms() {
    const grid = document.getElementById('room-grid');
    if (!grid) return;
    fetch('api/rooms/get_rooms.php')
        .then(r => r.json())
        .then(function(data) {
            grid.innerHTML = '';
            if (!Array.isArray(data) || !data.length) {
                grid.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:2rem;grid-column:1/-1;">No rooms added yet.</div>';
                return;
            }
            data.forEach(function(room) {
                const avail = room.capacity - room.occupied;
                const pct   = room.capacity > 0 ? Math.round((room.occupied / room.capacity) * 100) : 0;
                const statusColors = { available:'#22c55e', full:'#ef4444', maintenance:'#f59e0b' };
                const typeIcons    = {
                    'General Ward':'fa-bed', 'ICU':'fa-procedures',
                    'Maternity':'fa-baby', 'Surgery':'fa-cut',
                    'Private':'fa-door-closed', 'Emergency':'fa-ambulance'
                };
                const sc = statusColors[room.status] || '#94a3b8';
                const ic = typeIcons[room.room_type] || 'fa-bed';
                const isAdmin = currentUser.role === 'admin';

                grid.innerHTML += `
                <div class="room-card" style="border-top-color:${sc};">
                    <i class="fas ${ic}" style="color:${sc};"></i>
                    <h3>${room.room_number}</h3>
                    <p style="font-weight:600;color:#374151;">${room.room_type}</p>
                    <div style="margin:.5rem 0;">
                        <div style="background:#f1f5f9;border-radius:20px;height:8px;overflow:hidden;">
                            <div style="background:${sc};height:100%;width:${pct}%;border-radius:20px;transition:width .3s;"></div>
                        </div>
                        <p style="font-size:.78rem;margin-top:4px;color:#64748b;">${room.occupied}/${room.capacity} beds occupied</p>
                    </div>
                    <span style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:.75rem;font-weight:600;background:${sc}20;color:${sc};">${room.status}</span>
                    ${room.notes ? `<p style="font-size:.78rem;color:#94a3b8;margin-top:.4rem;">${room.notes}</p>` : ''}
                    ${isAdmin ? `
                    <div style="display:flex;gap:6px;margin-top:.75rem;justify-content:center;">
                        <button onclick="openUpdateRoom(${room.id},'${room.room_number}',${room.occupied},'${room.status}','${(room.notes||'').replace(/'/g,"\\'")}',${room.capacity})"
                            style="padding:4px 10px;background:#8b5cf6;color:white;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteRoom(${room.id},'${room.room_number}')"
                            style="padding:4px 10px;background:#ef4444;color:white;border:none;border-radius:4px;cursor:pointer;font-size:.78rem;">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>` : ''}
                </div>`;
            });
        })
        .catch(function() { grid.innerHTML = '<div style="text-align:center;color:red;padding:2rem;grid-column:1/-1;">Error loading rooms</div>'; });
}

function openUpdateRoom(id, number, occupied, status, notes, capacity) {
    document.getElementById('update-room-id').value      = id;
    document.getElementById('update-room-name').textContent = 'Room: ' + number + ' (Capacity: ' + capacity + ')';
    document.getElementById('update-room-occupied').value = occupied;
    document.getElementById('update-room-occupied').max   = capacity;
    document.getElementById('update-room-status').value  = status;
    document.getElementById('update-room-notes').value   = notes;
    openModal('updateRoomModal');
}

function deleteRoom(id, number) {
    if (!confirm('Remove room ' + number + '? This cannot be undone.')) return;
    const fd = new FormData();
    fd.append('id', id);
    fetch('api/rooms/delete_room.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') {
                showToast('Room ' + number + ' removed.', 'success');
                loadRooms();
                loadStatCounts();
            } else {
                showToast('Error: ' + data.message, 'error');
            }
        });
}

// ===== STATS =====
function loadStatCounts() {
    const sp = document.getElementById('stat-patients');
    if (sp) fetch('api/patients/get_patients.php').then(r=>r.json()).then(function(d){ sp.textContent=Array.isArray(d)?d.length:0; });

    const sa = document.getElementById('stat-appointments');
    if (sa) fetch('api/appointments/get_appointment.php').then(r=>r.json()).then(function(d){ sa.textContent=Array.isArray(d)?d.length:0; });

    const sr = document.getElementById('stat-rooms');
    if (sr) fetch('api/rooms/get_rooms.php').then(r=>r.json()).then(function(d){
        sr.textContent = Array.isArray(d) ? d.filter(function(r){return r.status==='available';}).length : 0;
    });
}

// ===== DROPDOWNS =====
function populateDropdowns() {
    fetch('api/patients/get_patients.php')
        .then(r => r.json())
        .then(function(data) {
            if (!Array.isArray(data)) return;
            ['appt-patient-select', 'bill-patient-select', 'lab-patient-select', 'rx-patient-select'].forEach(function(id) {
                const sel = document.getElementById(id);
                if (!sel) return;
                // Keep the placeholder, rebuild the rest
                sel.innerHTML = '<option value="">-- Select Patient --</option>';
                data.forEach(function(p) {
                    sel.innerHTML += `<option value="${p.id}">${p.name} (ID: ${p.id})</option>`;
                });
            });
        })
        .catch(function() {
            console.warn('populateDropdowns: could not load patients');
        });
}

// ===== HELPERS =====
function formatDate(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString() + ' ' + d.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
}

function showToast(message, type) {
    const existing = document.getElementById('toast-msg');
    if (existing) existing.remove();
    const toast = document.createElement('div');
    toast.id = 'toast-msg';
    toast.textContent = message;
    toast.style.cssText = `position:fixed;bottom:20px;right:20px;z-index:99999;padding:12px 20px;border-radius:8px;font-size:.9rem;font-weight:500;box-shadow:0 4px 15px rgba(0,0,0,.2);background:${type==='success'?'#22c55e':'#ef4444'};color:white;animation:slideIn .3s ease;`;
    document.body.appendChild(toast);
    setTimeout(function(){ toast.remove(); }, 3500);
}

// ===== PATIENT CREDENTIALS SLIP =====
// Shows a printable slip with username + temp password after a patient is registered.
// Receptionist prints it and hands it to the patient at the desk.
// Patient logs in and changes their password immediately.
function showTokenSlip(patientId, username, tempPassword) {
    const existing = document.getElementById('token-slip-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'token-slip-overlay';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(26,35,50,.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1.5rem;';

    overlay.innerHTML = `
    <div style="background:white;border-radius:16px;padding:2rem;max-width:420px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.2);text-align:center;">
        <div style="width:56px;height:56px;border-radius:14px;background:#d1fae5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto .9rem;">
            <i class="fas fa-check-circle"></i>
        </div>
        <h3 style="font-size:1.2rem;font-weight:800;color:#1a2332;margin-bottom:.3rem;">Patient Registered</h3>
        <p style="font-size:.85rem;color:#6b8aad;margin-bottom:1.5rem;">Print this slip and hand it to the patient. They use these credentials to log in.</p>

        <div style="background:#f0f7ff;border:2px dashed #bfdbfe;border-radius:12px;padding:1.25rem;margin-bottom:1.25rem;text-align:left;">
            <div style="display:flex;justify-content:space-between;margin-bottom:.75rem;">
                <span style="font-size:.75rem;font-weight:700;color:#6b8aad;text-transform:uppercase;letter-spacing:.06em;">Patient ID</span>
                <span style="font-size:1.1rem;font-weight:900;color:#2563eb;letter-spacing:2px;">#${String(patientId).padStart(5,'0')}</span>
            </div>
            <div style="border-top:1px dashed #bfdbfe;margin:.6rem 0;"></div>
            <div style="display:flex;justify-content:space-between;margin-bottom:.5rem;">
                <span style="font-size:.75rem;font-weight:700;color:#6b8aad;text-transform:uppercase;letter-spacing:.06em;">Username</span>
                <span style="font-size:1rem;font-weight:800;color:#1a2332;font-family:monospace;">${username}</span>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span style="font-size:.75rem;font-weight:700;color:#6b8aad;text-transform:uppercase;letter-spacing:.06em;">Temp Password</span>
                <span style="font-size:1rem;font-weight:800;color:#1a2332;font-family:monospace;">${tempPassword}</span>
            </div>
        </div>

        <div style="background:#fef3c7;border-radius:8px;padding:.6rem .9rem;font-size:.8rem;color:#92400e;margin-bottom:1.25rem;text-align:left;">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Tell the patient:</strong> Log in at <strong>http://localhost/pms/</strong> and change your password immediately after first login.
        </div>

        <div style="display:flex;gap:.75rem;justify-content:center;">
            <button onclick="printCredSlip(${patientId},'${username}','${tempPassword}')"
                style="padding:.6rem 1.2rem;background:#2563eb;color:white;border:none;border-radius:8px;font-size:.88rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:.4rem;">
                <i class="fas fa-print"></i> Print Slip
            </button>
            <button onclick="document.getElementById('token-slip-overlay').remove()"
                style="padding:.6rem 1.2rem;background:#f1f5f9;color:#374151;border:none;border-radius:8px;font-size:.88rem;font-weight:700;cursor:pointer;">
                Close
            </button>
        </div>
    </div>`;

    document.body.appendChild(overlay);
}

function printCredSlip(patientId, username, tempPassword) {
    const pw = window.open('', '_blank');
    pw.document.write(
        '<!DOCTYPE html><html><head><title>Patient Login Slip</title>' +
        '<style>body{font-family:sans-serif;padding:40px;max-width:400px;margin:0 auto;text-align:center;}' +
        'h2{color:#1a2332;margin-bottom:4px;}' +
        '.box{border:2px dashed #2563eb;border-radius:12px;padding:20px;margin:20px 0;text-align:left;}' +
        '.row{display:flex;justify-content:space-between;margin-bottom:10px;font-size:14px;}' +
        '.lbl{color:#6b8aad;font-weight:700;text-transform:uppercase;font-size:11px;letter-spacing:1px;}' +
        '.val{font-weight:900;font-family:monospace;font-size:15px;color:#1a2332;}' +
        '.warn{background:#fef3c7;border-radius:8px;padding:10px;font-size:12px;color:#92400e;margin-top:16px;text-align:left;}' +
        '</style></head><body>' +
        '<h2>CareStream PMS</h2>' +
        '<p style="color:#6b8aad;font-size:13px;">Patient Portal Login Slip</p>' +
        '<div class="box">' +
        '<div class="row"><span class="lbl">Patient ID</span><span class="val">#' + String(patientId).padStart(5,'0') + '</span></div>' +
        '<hr style="border:none;border-top:1px dashed #bfdbfe;margin:8px 0;">' +
        '<div class="row"><span class="lbl">Username</span><span class="val">' + username + '</span></div>' +
        '<div class="row"><span class="lbl">Password</span><span class="val">' + tempPassword + '</span></div>' +
        '</div>' +
        '<div class="warn">&#9888; <strong>Important:</strong> Log in at <strong>http://localhost/pms/</strong> and change your password immediately.</div>' +
        '<script>window.print();<\/script></body></html>'
    );
    pw.document.close();
}
/**
 * Fetches and displays active emergency cases
 */
async function loadEmergencyFeed() {
    const feedContainer = document.getElementById('emergency-feed');
    if (!feedContainer) return;
    try {
        const response = await fetch('api/emergency/get_active_cases.php');
        const cases = await response.json();

        if (!Array.isArray(cases) || cases.length === 0) {
            feedContainer.innerHTML = '<p style="text-align:center;color:#94a3b8;padding:2rem;grid-column:1/-1;">No active emergency cases.</p>';
            return;
        }

        // Use currentUser.role directly — never rely on canDo for this check
        const role = (currentUser && currentUser.role) ? currentUser.role : (window.SESSION ? window.SESSION.role : '');
        const canDischarge = (role === 'receptionist');
        const triageColors = { red:'#ef4444', yellow:'#f59e0b', green:'#22c55e' };

        feedContainer.innerHTML = cases.map(function(e) {
            const tc       = triageColors[(e.triage_level || '').toLowerCase()] || '#94a3b8';
            const isPaid   = e.bill_paid == 1 || e.bill_paid === true;
            const isWalkin = e.is_walkin == 1 || e.is_walkin === true;

            // Registered vs walk-in badge — visually distinct
            const typeBadge = isWalkin
                ? '<span style="background:#fef3c7;color:#92400e;padding:2px 9px;border-radius:20px;font-size:.7rem;font-weight:700;margin-left:6px;border:1px solid #fcd34d;">' +
                  '<i class="fas fa-user-clock"></i> Walk-in (No ID)</span>'
                : '<span style="background:#eff6ff;color:#1d4ed8;padding:2px 9px;border-radius:20px;font-size:.7rem;font-weight:700;margin-left:6px;border:1px solid #bfdbfe;">' +
                  '<i class="fas fa-id-card"></i> Registered</span>';

            // Walk-in reminder for receptionist
            const walkinNote = (isWalkin && canDischarge)
                ? '<div style="background:#fffbeb;border-radius:5px;padding:.3rem .6rem;font-size:.74rem;color:#92400e;margin-top:.4rem;border-left:2px solid #f59e0b;">' +
                  '<i class="fas fa-exclamation-triangle"></i> Walk-in — no patient record. Update details after stabilisation.</div>'
                : '';

            // Patient info line
            const patientInfo = isWalkin
                ? '<div style="font-size:.78rem;color:#92400e;margin-bottom:3px;font-weight:600;">' +
                  '<i class="fas fa-user-slash" style="margin-right:3px;"></i>No Patient ID' +
                  (e.patient_phone ? ' &nbsp;·&nbsp; <i class="fas fa-phone" style="margin-right:2px;"></i>' + e.patient_phone : '') +
                  '</div>'
                : '<div style="font-size:.78rem;color:#1d4ed8;margin-bottom:3px;font-weight:600;">' +
                  '<i class="fas fa-id-card" style="margin-right:3px;"></i>ID: <strong>#' + String(e.patient_id).padStart(5,'0') + '</strong>' +
                  (e.patient_phone ? ' &nbsp;·&nbsp; <i class="fas fa-phone" style="margin-right:2px;"></i>' + e.patient_phone : '') +
                  '</div>';

            // ONLY receptionist sees discharge button — doctor sees read-only
            let actionArea = '';
            if (canDischarge) {
                actionArea = isPaid
                    ? '<button onclick="dischargeEmergency(' + e.id + ',' + e.patient_id + ')" ' +
                      'style="margin-top:.6rem;padding:5px 12px;background:#22c55e;color:white;border:none;border-radius:6px;cursor:pointer;font-size:.8rem;font-weight:600;width:100%;">' +
                      '<i class="fas fa-sign-out-alt"></i> Discharge (Bill Paid)</button>'
                    : '<div style="margin-top:.6rem;background:#fef3c7;border-radius:6px;padding:.4rem .7rem;font-size:.75rem;color:#92400e;text-align:center;">' +
                      '<i class="fas fa-exclamation-triangle"></i> Bill not paid — <a href="billing.html" style="color:#92400e;font-weight:700;">go to Billing</a> to create &amp; pay' +
                      '</div>';
            }

            return '<div style="background:white;border-radius:12px;padding:1rem;border-left:4px solid ' + tc + ';' +
                (isWalkin ? 'border-top:2px dashed #fcd34d;' : '') +
                'box-shadow:0 2px 8px rgba(0,0,0,.07);">' +
                '<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.4rem;">' +
                '<div>' +
                '<strong style="color:#1e293b;font-size:.95rem;">' + (e.patient_name || 'Unknown') + '</strong>' +
                typeBadge +
                '</div>' +
                '<span style="background:' + tc + '20;color:' + tc + ';padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:700;white-space:nowrap;margin-left:4px;">' + e.triage_level + '</span>' +
                '</div>' +
                patientInfo +
                '<div style="font-size:.82rem;color:#64748b;">' +
                '<i class="fas fa-bed" style="margin-right:4px;"></i>' + (e.room_number || 'Triage Area') +
                '</div>' +
                '<div style="font-size:.78rem;color:#94a3b8;margin-top:2px;">' +
                '<i class="fas fa-clock" style="margin-right:4px;"></i>Arrived: ' + new Date(e.arrival_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) +
                '</div>' +
                walkinNote +
                actionArea +
                '</div>';
        }).join('');
    } catch (error) {
        feedContainer.innerHTML = '<p style="text-align:center;color:red;padding:1rem;grid-column:1/-1;">Error loading emergency feed.</p>';
    }
}

/**
 * Handles the submission of the emergency registration form
 * Supports both existing patients and walk-in (unregistered) patients
 */
async function handleEmergencySubmit(event) {
    event.preventDefault();

    const walkinPanel = document.getElementById('emg-walkin-panel');
    const isWalkin    = walkinPanel && walkinPanel.style.display !== 'none';
    const triage      = document.querySelector('#emergency-form select[name="triage_level"]').value;
    const roomId      = document.getElementById('emergency-room-select').value;

    if (!triage) { showToast('Please select a triage level.', 'error'); return; }
    if (!roomId)  { showToast('Please assign a room.', 'error'); return; }

    try {
        let patientId = null;

        if (isWalkin) {
            // Register walk-in patient first
            const name   = (document.getElementById('emg-walkin-name').value || '').trim() || 'Unknown Walk-in';
            const gender = document.getElementById('emg-walkin-gender').value;
            const phone  = (document.getElementById('emg-walkin-phone').value || '').trim();

            const regFd = new FormData();
            regFd.append('name',      name);
            regFd.append('gender',    gender);
            regFd.append('is_walkin', '1');
            if (phone) regFd.append('phone', phone);

            const regRes  = await fetch('api/patients/add_patient.php', { method:'POST', body:regFd });
            const regData = await regRes.json();

            if (regData.status !== 'success') {
                showToast('Could not register walk-in patient: ' + (regData.message || 'Unknown error'), 'error');
                return;
            }
            patientId = regData.patient_id;
            showToast('Walk-in patient registered as #' + patientId, 'success');
        } else {
            patientId = document.getElementById('emergency-patient-select').value;
            if (!patientId) {
                showToast('Please select a patient.', 'error');
                return;
            }
        }

        // Submit emergency case
        const fd = new FormData();
        fd.append('patient_id',   patientId);
        fd.append('triage_level', triage);
        fd.append('room_id',      roomId);

        const response = await fetch('api/emergency/add_emergency.php', { method:'POST', body:fd });
        const result   = await response.json();

        if (result.status === 'success') {
            showToast('Emergency case registered!', 'success');
            closeEmergencyModal();
            loadEmergencyFeed();
            if (typeof loadPatientTable === 'function') loadPatientTable();
            if (typeof loadStatCounts  === 'function') loadStatCounts();
        } else {
            showToast('Error: ' + result.message, 'error');
        }
    } catch (error) {
        showToast('Submission failed. Please try again.', 'error');
    }
}

function switchEmgTab(tab) {
    const existingPanel = document.getElementById('emg-existing-panel');
    const walkinPanel   = document.getElementById('emg-walkin-panel');
    const tabExisting   = document.getElementById('emg-tab-existing');
    const tabWalkin     = document.getElementById('emg-tab-walkin');
    const patientSel    = document.getElementById('emergency-patient-select');

    if (tab === 'existing') {
        existingPanel.style.display = '';
        walkinPanel.style.display   = 'none';
        tabExisting.style.cssText   = 'flex:1;padding:.45rem;border-radius:6px;border:2px solid #ef4444;background:#ef4444;color:white;font-size:.82rem;font-weight:600;cursor:pointer;';
        tabWalkin.style.cssText     = 'flex:1;padding:.45rem;border-radius:6px;border:2px solid #e2e8f0;background:white;color:#64748b;font-size:.82rem;font-weight:600;cursor:pointer;';
        if (patientSel) patientSel.required = true;
    } else {
        existingPanel.style.display = 'none';
        walkinPanel.style.display   = '';
        tabWalkin.style.cssText     = 'flex:1;padding:.45rem;border-radius:6px;border:2px solid #ef4444;background:#ef4444;color:white;font-size:.82rem;font-weight:600;cursor:pointer;';
        tabExisting.style.cssText   = 'flex:1;padding:.45rem;border-radius:6px;border:2px solid #e2e8f0;background:white;color:#64748b;font-size:.82rem;font-weight:600;cursor:pointer;';
        if (patientSel) patientSel.required = false;
    }
}
async function loginPatient() {
    const pId = document.querySelector('input[name="patient_id"]').value;
    const user = document.querySelector('input[name="username"]').value;

    const formData = new FormData();
    formData.append('patient_id', pId);
    formData.append('username', user);

    try {
        const response = await fetch('api/auth/login_patient.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.status === 'success') {
            window.location.href = 'patient_portal.php';
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error("Login failed", error);
    }
}
// ===== EMERGENCY =====

function openEmergencyModal() {
    // Always reset to existing patient tab
    switchEmgTab('existing');

    // Populate patient dropdown
    const sel = document.getElementById('emergency-patient-select');
    if (sel) {
        fetch('api/patients/get_patients.php')
            .then(r => r.json())
            .then(function(data) {
                sel.innerHTML = '<option value="">-- Select Patient --</option>';
                if (Array.isArray(data)) {
                    data.forEach(function(p) {
                        sel.innerHTML += '<option value="' + p.id + '">' + p.name + ' (ID: ' + p.id + ')</option>';
                    });
                }
            });
    }

    // Populate room dropdown — all available rooms
    const roomSel = document.getElementById('emergency-room-select');
    if (roomSel) {
        fetch('api/rooms/get_rooms.php')
            .then(r => r.json())
            .then(function(data) {
                roomSel.innerHTML = '<option value="">-- Select Room --</option>';
                if (Array.isArray(data)) {
                    data.filter(function(r) { return r.status !== 'maintenance'; })
                        .forEach(function(r) {
                            const avail = r.capacity - r.occupied;
                            roomSel.innerHTML += '<option value="' + r.id + '">[' + r.room_type + '] ' + r.room_number + ' (' + avail + ' free)</option>';
                        });
                }
            });
    }

    openModal('emergency-modal');
}

function closeEmergencyModal() {
    closeModal('emergency-modal');
    const form = document.getElementById('emergency-form');
    if (form) form.reset();
    // Clear walk-in fields
    const nameEl = document.getElementById('emg-walkin-name');
    const phoneEl = document.getElementById('emg-walkin-phone');
    if (nameEl) nameEl.value = '';
    if (phoneEl) phoneEl.value = '';
}

/**
 * Mark the pending bill as paid from the emergency feed on dashboard.
 * Uses the single-step endpoint that finds and marks the bill in one request.
 */
function markEmergencyPaid(patient_id) {
    if (!confirm('Mark the pending bill for this patient as paid?')) return;
    const fd = new FormData();
    fd.append('patient_id', patient_id);
    fetch('api/billing/mark_paid_by_patient.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(function(data) {
            if (data.status === 'success') {
                showToast(data.message || 'Bill marked as paid!', 'success');
                loadEmergencyFeed(); // refresh the dashboard emergency feed
            } else {
                showToast(data.message || 'Error marking bill as paid.', 'error');
            }
        })
        .catch(function() {
            showToast('Network error. Please try again.', 'error');
        });
}

/**
 * Discharge an emergency patient.
 * Only receptionists have emergency.discharge permission — the API enforces this.
 */
async function dischargeEmergency(caseId, patientId) {
    if (!confirm('Discharge this emergency patient? This will free their room and mark them as discharged.')) return;

    const fd = new FormData();
    fd.append('case_id',    caseId);
    fd.append('patient_id', patientId);

    try {
        const res  = await fetch('api/emergency/discharge_emergency.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            showToast('Patient discharged from emergency.', 'success');
            loadEmergencyFeed();
            loadStatCounts();
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    } catch (err) {
        showToast('Network error. Please try again.', 'error');
    }
}

// Auto-refresh handled in initPage()
