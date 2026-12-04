<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// Already logged in — no need to reset
if (isset($_SESSION['user_id']))    { header("Location: dashboard.php"); exit(); }
if (isset($_SESSION['patient_id'])) { header("Location: patient_portal.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | CareStream PMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card {
            background:white; border-radius:14px; padding:2.5rem 2rem;
            width:100%; max-width:440px;
            box-shadow:0 8px 30px rgba(0,0,0,.08);
        }
        .card-logo { text-align:center; margin-bottom:1.75rem; }
        .card-logo i { font-size:2.2rem; color:#2563eb; }
        .card-logo h2 { margin:.5rem 0 .25rem; color:#1e293b; font-size:1.3rem; }
        .card-logo p  { color:#64748b; font-size:.88rem; }
        .type-tabs { display:flex; gap:.5rem; margin-bottom:1.5rem; }
        .type-tab {
            flex:1; text-align:center; padding:.55rem .4rem;
            border:2px solid #e2e8f0; border-radius:8px;
            cursor:pointer; font-size:.78rem; font-weight:600; color:#64748b;
            transition:all .2s;
        }
        .type-tab.active { border-color:#2563eb; color:#2563eb; background:#eff6ff; }
        #result-box {
            display:none; margin-top:1rem; padding:1rem;
            border-radius:8px; font-size:.88rem; line-height:1.6;
        }
        .result-success { background:#f0fdf4; border:1px solid #86efac; color:#166534; }
        .result-error   { background:#fef2f2; border:1px solid #fca5a5; color:#991b1b; }
        .reset-link-box {
            background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;
            padding:.6rem .8rem; margin-top:.75rem; word-break:break-all;
            font-family:monospace; font-size:.82rem; color:#1e293b;
        }
        .back-link { text-align:center; margin-top:1.25rem; font-size:.85rem; color:#64748b; }
        .back-link a { color:#2563eb; text-decoration:none; font-weight:600; }
        .form-group { margin-bottom:.1rem; }
        .form-group label { display:block; font-size:.82rem; color:#475569; margin-bottom:4px; font-weight:500; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-logo">
        <i class="fas fa-key"></i>
        <h2>Forgot Password</h2>
        <p>Enter your email to get a reset link</p>
    </div>

    <!-- Account type selector -->
    <div class="type-tabs">
        <div class="type-tab active" onclick="setType('staff')" id="tab-staff">
            <i class="fas fa-user-tie"></i> Staff
        </div>
        <div class="type-tab" onclick="setType('patient')" id="tab-patient">
            <i class="fas fa-user-injured"></i> Patient (Email)
        </div>
        <div class="type-tab" onclick="setType('patient_phone')" id="tab-patient_phone">
            <i class="fas fa-phone"></i> Patient (No Email)
        </div>
    </div>

    <!-- Staff / Patient-with-email form -->
    <form id="forgotForm" onsubmit="doReset(event)">
        <input type="hidden" id="account-type" value="staff">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" id="reset-email"
                   placeholder="Enter your registered email" required>
        </div>
        <button type="submit" class="btn-primary full-width" id="reset-btn">
            <i class="fas fa-paper-plane"></i> Get Reset Link
        </button>
    </form>

    <!-- Patient reset by ID + phone (no email needed) -->
    <form id="phoneResetForm" onsubmit="doPhoneReset(event)" style="display:none;">
        <div style="background:#eff6ff;border-radius:8px;padding:.75rem 1rem;margin-bottom:1.1rem;font-size:.83rem;color:#1e40af;border-left:3px solid #3b82f6;">
            <i class="fas fa-info-circle"></i>
            Use this if your account was created by the receptionist and you never set an email.
            Enter your <strong>Patient ID</strong> (from your registration slip) and the
            <strong>phone number</strong> the receptionist recorded for you.
        </div>
        <div class="form-group">
            <label>Patient ID</label>
            <input type="text" name="patient_id" id="reset-patient-id"
                   placeholder="e.g. 27  (numbers only, ignore leading zeros)" 
                   pattern="[0-9]+" inputmode="numeric" required>
        </div>
        <div class="form-group" style="margin-top:.75rem;">
            <label>Phone Number (as registered)</label>
            <input type="text" name="phone" id="reset-phone"
                   placeholder="e.g. 0911234567" required>
        </div>
        <div class="form-group" style="margin-top:.75rem;">
            <label>New Password</label>
            <input type="password" name="new_password" id="reset-new-pw"
                   placeholder="Min 6 characters" minlength="6" required>
        </div>
        <div class="form-group" style="margin-top:.75rem;">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" id="reset-confirm-pw"
                   placeholder="Repeat new password" required>
        </div>
        <button type="submit" class="btn-primary full-width" id="phone-reset-btn"
                style="margin-top:.5rem;">
            <i class="fas fa-key"></i> Reset My Password
        </button>
    </form>

    <div id="result-box"></div>

    <div class="back-link">
        <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
    </div>
</div>

<script>
function setType(type) {
    document.getElementById('account-type').value = type;
    document.querySelectorAll('.type-tab').forEach(function(t) { t.classList.remove('active'); });
    document.getElementById('tab-' + type).classList.add('active');
    document.getElementById('result-box').style.display = 'none';

    const isPhone = type === 'patient_phone';
    document.getElementById('forgotForm').style.display     = isPhone ? 'none' : '';
    document.getElementById('phoneResetForm').style.display = isPhone ? ''     : 'none';

    if (!isPhone) {
        document.getElementById('reset-email').value = '';
        document.getElementById('reset-email').placeholder =
            type === 'patient' ? 'Email used when registering portal account' : 'Your staff email address';
    }
}

async function doReset(e) {
    e.preventDefault();
    const btn   = document.getElementById('reset-btn');
    const box   = document.getElementById('result-box');
    const email = document.getElementById('reset-email').value.trim();
    const type  = document.getElementById('account-type').value;

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    btn.disabled  = true;
    box.style.display = 'none';

    try {
        const fd = new FormData();
        fd.append('email', email);
        fd.append('type',  type);

        const res  = await fetch('api/auth/forgot_password.php', { method:'POST', body:fd });
        const data = await res.json();

        if (data.status === 'success') {
            box.className = 'result-success';
            box.innerHTML =
                '<strong><i class="fas fa-check-circle"></i> Reset link generated!</strong><br>' +
                'Copy the link below and open it in your browser:<br>' +
                '<div class="reset-link-box">' + data.reset_link + '</div>' +
                '<small style="color:#64748b;margin-top:.5rem;display:block;">Link expires in 2 hours.</small>';
        } else {
            box.className = 'result-error';
            box.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Email not found.');
        }
        box.style.display = 'block';
    } catch(err) {
        box.className = 'result-error';
        box.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
        box.style.display = 'block';
    } finally {
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Get Reset Link';
        btn.disabled  = false;
    }
}

async function doPhoneReset(e) {
    e.preventDefault();
    const btn  = document.getElementById('phone-reset-btn');
    const box  = document.getElementById('result-box');
    const pwd  = document.getElementById('reset-new-pw').value;
    const conf = document.getElementById('reset-confirm-pw').value;

    box.style.display = 'none';

    if (pwd !== conf) {
        box.className = 'result-error';
        box.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match.';
        box.style.display = 'block';
        return;
    }

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';
    btn.disabled  = true;

    try {
        const res  = await fetch('api/auth/patient_reset_by_phone.php', {
            method: 'POST',
            body: new FormData(e.target)
        });
        const data = await res.json();

        if (data.status === 'success') {
            box.className = 'result-success';
            box.innerHTML =
                '<strong><i class="fas fa-check-circle"></i> Password reset!</strong><br>' +
                data.message +
                (data.username ? '<br><br><strong>Your username is: <code style="background:#d1fae5;padding:2px 8px;border-radius:4px;">' + data.username + '</code></strong><br><small>Use this to log in.</small>' : '') +
                '<br><br>' +
                '<a href="login.php" style="color:#166534;font-weight:600;">' +
                '<i class="fas fa-sign-in-alt"></i> Go to Patient Login</a>';
            document.getElementById('phoneResetForm').style.display = 'none';
        } else {
            box.className = 'result-error';
            box.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
        }
        box.style.display = 'block';
    } catch(err) {
        box.className = 'result-error';
        box.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
        box.style.display = 'block';
    } finally {
        btn.innerHTML = '<i class="fas fa-key"></i> Reset My Password';
        btn.disabled  = false;
    }
}
</script>
</body>
</html>
