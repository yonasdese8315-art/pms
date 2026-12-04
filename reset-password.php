<?php
require_once 'config/db.php';

$token = trim($_GET['token'] ?? '');
$type  = trim($_GET['type']  ?? 'staff');

if (empty($token)) {
    die('<p style="font-family:sans-serif;color:red;padding:2rem;">Invalid or missing reset token.</p>');
}

$token_hash = hash('sha256', $token);
$error      = '';
$valid      = false;
$user_id    = null;

try {
    // All accounts (patient and staff) are now in the unified users table.
    if ($type === 'patient') {
        $stmt = $conn->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = ? AND reset_token_expires_at > NOW() AND role = 'patient'"
        );
    } else {
        $stmt = $conn->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = ? AND reset_token_expires_at > NOW() AND role != 'patient'"
        );
    }
    $stmt->execute([$token_hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $valid   = true;
        $user_id = $row['id'];
    } else {
        $error = 'This reset link is invalid or has expired. Please request a new one.';
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | CareStream PMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card {
            background:white; border-radius:14px; padding:2.5rem 2rem;
            width:100%; max-width:420px;
            box-shadow:0 8px 30px rgba(0,0,0,.08);
        }
        .card-logo { text-align:center; margin-bottom:1.75rem; }
        .card-logo i { font-size:2.2rem; color:#2563eb; }
        .card-logo h2 { margin:.5rem 0 .25rem; color:#1e293b; font-size:1.3rem; }
        .card-logo p  { color:#64748b; font-size:.88rem; }
        .msg { padding:.75rem 1rem; border-radius:8px; font-size:.88rem; margin-bottom:1rem; }
        .msg-error   { background:#fef2f2; border:1px solid #fca5a5; color:#991b1b; }
        .msg-success { background:#f0fdf4; border:1px solid #86efac; color:#166534; }
        .back-link { text-align:center; margin-top:1.25rem; font-size:.85rem; }
        .back-link a { color:#2563eb; text-decoration:none; font-weight:600; }
        .strength-bar { height:4px; border-radius:4px; margin-top:.3rem; transition:all .3s; background:#e2e8f0; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-logo">
        <i class="fas fa-lock-open"></i>
        <h2>Set New Password</h2>
        <p><?= $type === 'patient' ? 'Patient Portal' : 'Staff Account' ?></p>
    </div>

    <?php if (!$valid): ?>
        <div class="msg msg-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <div class="back-link">
            <a href="forgot-password.php"><i class="fas fa-redo"></i> Request a new reset link</a>
        </div>

    <?php else: ?>
        <div id="form-msg" style="display:none;" class="msg"></div>

        <form id="resetForm" onsubmit="doUpdate(event)">
            <input type="hidden" name="token"   value="<?= htmlspecialchars($token) ?>">
            <input type="hidden" name="type"    value="<?= htmlspecialchars($type) ?>">

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="password" id="new-password"
                       placeholder="Min 8 characters" minlength="8" required
                       oninput="checkStrength(this.value)">
                <div class="strength-bar" id="strength-bar"></div>
                <small id="strength-label" style="font-size:.75rem;color:#64748b;"></small>
            </div>
            <div class="form-group" style="margin-top:.75rem;">
                <label>Confirm Password</label>
                <input type="password" name="confirm" id="confirm-password"
                       placeholder="Repeat new password" required>
            </div>

            <button type="submit" class="btn-primary full-width" id="update-btn" style="margin-top:1rem;">
                <i class="fas fa-save"></i> Save New Password
            </button>
        </form>

        <div class="back-link">
            <a href="login.php">
                <i class="fas fa-arrow-left"></i> Back to Login
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function checkStrength(val) {
    const bar   = document.getElementById('strength-bar');
    const label = document.getElementById('strength-label');
    if (!val) { bar.style.width='0'; bar.style.background='#e2e8f0'; label.textContent=''; return; }
    let score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { w:'20%', c:'#ef4444', t:'Very weak' },
        { w:'40%', c:'#f97316', t:'Weak' },
        { w:'60%', c:'#f59e0b', t:'Fair' },
        { w:'80%', c:'#84cc16', t:'Good' },
        { w:'100%',c:'#22c55e', t:'Strong' }
    ];
    const l = levels[Math.min(score, 4)];
    bar.style.width      = l.w;
    bar.style.background = l.c;
    label.textContent    = l.t;
    label.style.color    = l.c;
}

async function doUpdate(e) {
    e.preventDefault();
    const msg  = document.getElementById('form-msg');
    const pwd  = document.getElementById('new-password').value;
    const conf = document.getElementById('confirm-password').value;
    const btn  = document.getElementById('update-btn');

    msg.style.display = 'none';

    if (pwd !== conf) {
        msg.className = 'msg msg-error';
        msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match.';
        msg.style.display = 'block';
        return;
    }
    if (pwd.length < 8) {
        msg.className = 'msg msg-error';
        msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> Password must be at least 8 characters.';
        msg.style.display = 'block';
        return;
    }

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled  = true;

    try {
        const res  = await fetch('api/auth/update_password.php', { method:'POST', body:new FormData(e.target) });
        const data = await res.json();

        if (data.status === 'success') {
            msg.className = 'msg msg-success';
            msg.innerHTML = '<i class="fas fa-check-circle"></i> Password updated! Redirecting to login...';
            msg.style.display = 'block';
            document.getElementById('resetForm').style.display = 'none';
            setTimeout(function() {
                window.location.href = data.redirect;
            }, 1800);
        } else {
            msg.className = 'msg msg-error';
            msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Error updating password.');
            msg.style.display = 'block';
            btn.innerHTML = '<i class="fas fa-save"></i> Save New Password';
            btn.disabled  = false;
        }
    } catch(err) {
        msg.className = 'msg msg-error';
        msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
        msg.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-save"></i> Save New Password';
        btn.disabled  = false;
    }
}
</script>
</body>
</html>
