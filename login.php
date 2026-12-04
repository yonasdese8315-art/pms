<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id']))    { header("Location: dashboard.php");    exit(); }
if (isset($_SESSION['patient_id'])) { header("Location: patient_portal.php"); exit(); }

require_once 'config/db.php';
$adminExists = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | HealthCare PMS</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: linear-gradient(150deg, #fff5f5 0%, #fef2f2 50%, #fff0f0 100%);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Inter','Segoe UI', system-ui, sans-serif;
            padding: 1.5rem;
        }
        .login-wrap { width: 100%; max-width: 420px; }
        .back-home {
            display: inline-flex; align-items: center; gap: .4rem;
            color: #4a6080; font-size: .85rem; font-weight: 600;
            text-decoration: none; margin-bottom: 1.25rem; transition: color .2s;
        }
        .back-home:hover { color: #E74C3C; }
        .login-card {
            background: white; border-radius: 20px; padding: 2.5rem 2.2rem;
            box-shadow: 0 8px 40px rgba(231,76,60,.1); border: 1px solid #fecaca;
        }
        .login-logo { text-align: center; margin-bottom: 1.75rem; }
        .login-logo .logo-icon {
            width: 64px; height: 64px; border-radius: 18px;
            background: linear-gradient(135deg, #E74C3C, #c0392b);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; color: white; margin: 0 auto .9rem;
            box-shadow: 0 6px 20px rgba(231,76,60,.3);
        }
        .login-logo h2 { font-size: 1.45rem; font-weight: 800; color: #1a2332; margin-bottom: .2rem; }
        .login-logo p  { font-size: .88rem; color: #6b8aad; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: .82rem; font-weight: 700; color: #374151; margin-bottom: .35rem; }
        .input-wrap { position: relative; display: flex; align-items: center; }
        .input-wrap i.field-icon {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #94a3b8; font-size: .9rem; pointer-events: none; z-index: 1;
        }
        .input-wrap input {
            flex: 1; width: 100%; padding: .65rem 2.8rem .65rem 2.4rem;
            border: 1.5px solid #fecaca; border-radius: 9px;
            font-size: .92rem; color: #1a2332; background: #fff8f8;
            transition: border-color .2s, box-shadow .2s; outline: none;
        }
        .input-wrap input:focus {
            border-color: #E74C3C; box-shadow: 0 0 0 3px rgba(231,76,60,.1); background: white;
        }
        .input-wrap input::placeholder { color: #b0c4d8; }
        .toggle-pw {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: #94a3b8;
            font-size: 1rem; padding: 6px; line-height: 1;
            display: flex; align-items: center; justify-content: center;
        }
        .toggle-pw:hover { color: #E74C3C; }
        .btn-login {
            width: 100%; padding: .75rem;
            background: linear-gradient(135deg, #E74C3C, #c0392b);
            color: white; border: none; border-radius: 10px;
            font-size: .97rem; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: .5rem;
            box-shadow: 0 4px 16px rgba(231,76,60,.3); transition: all .2s; margin-top: .5rem;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(231,76,60,.38); }
        .btn-login:disabled { opacity: .7; cursor: not-allowed; transform: none; }
        .alert-box {
            padding: .7rem 1rem; border-radius: 8px; font-size: .85rem;
            margin-bottom: 1rem; display: none; align-items: center; gap: .5rem;
        }
        .alert-box.show { display: flex; }
        .alert-error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .admin-notice {
            background: #faf5ff; border: 1px solid #ddd6fe; border-radius: 10px;
            padding: .85rem 1rem; font-size: .84rem; color: #5b21b6;
            margin-bottom: 1.25rem; text-align: center;
        }
        .admin-notice a { color: #7c3aed; font-weight: 700; text-decoration: none; }
        .login-footer {
            text-align: center; margin-top: 1.4rem; font-size: .82rem; color: #6b8aad;
            display: flex; flex-direction: column; gap: .5rem;
        }
        .login-footer a { color: #E74C3C; font-weight: 600; text-decoration: none; }
        .login-footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="login-wrap">

    <a href="index.php" class="back-home">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>

    <div class="login-card">

        <div class="login-logo">
            <div class="logo-icon"><i class="fas fa-heart-pulse"></i></div>
            <h2>HealthCare PMS</h2>
            <p>Patient Management System — Bahir Dar</p>
        </div>

        <?php if ($adminExists === 0): ?>
        <div class="admin-notice">
            <i class="fas fa-user-shield"></i>
            No administrator account found.
            <a href="setup.php">Set up admin account →</a>
        </div>
        <?php endif; ?>

        <div class="alert-box" id="login-alert"></div>

        <form id="loginForm" autocomplete="off">
            <div class="form-group">
                <label for="login-user">Username</label>
                <div class="input-wrap">
                    <i class="fas fa-user field-icon"></i>
                    <input type="text" id="login-user" name="username"
                        placeholder="Enter your username"
                        autocomplete="off">
                </div>
            </div>
            <div class="form-group">
                <label for="login-pass">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock field-icon"></i>
                    <input type="password" id="login-pass" name="password"
                        placeholder="••••••••"
                        autocomplete="new-password">
                    <button type="button" class="toggle-pw" onclick="togglePw()" title="Show/hide password">
                        <i class="fas fa-eye" id="pw-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login" id="login-btn">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>

        <div class="login-footer">
            <a href="forgot-password.php">
                <i class="fas fa-key"></i> Forgot your password?
            </a>
        </div>

    </div>
</div>

<script>
function togglePw() {
    const inp = document.getElementById('login-pass');
    const eye = document.getElementById('pw-eye');
    if (inp.type === 'password') { inp.type = 'text';     eye.className = 'fas fa-eye-slash'; }
    else                         { inp.type = 'password'; eye.className = 'fas fa-eye'; }
}

// Force-clear fields on every page load so browser autofill never pre-populates them
window.addEventListener('load', function() {
    document.getElementById('login-user').value = '';
    document.getElementById('login-pass').value = '';
    document.getElementById('login-user').focus();
});

function showAlert(msg, type) {
    const el = document.getElementById('login-alert');
    el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    el.className = 'alert-box show alert-' + type;
}

document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn  = document.getElementById('login-btn');
    const user = document.getElementById('login-user').value.trim();
    const pass = document.getElementById('login-pass').value;

    // Custom validation messages
    if (!user && !pass) {
        showAlert('Please enter your username and password.', 'error');
        return;
    }
    if (!user) {
        showAlert('Please enter your username.', 'error');
        document.getElementById('login-user').focus();
        return;
    }
    if (!pass) {
        showAlert('Please enter your password.', 'error');
        document.getElementById('login-pass').focus();
        return;
    }

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
    btn.disabled  = true;
    document.getElementById('login-alert').className = 'alert-box';

    const fd = new FormData();
    fd.append('username', user);
    fd.append('password', pass);

    try {
        const sr = await fetch('api/auth/login.php', { method: 'POST', body: fd });
        const sd = await sr.json();
        if (sd.status === 'success') {
            showAlert('Login successful! Redirecting...', 'success');
            setTimeout(function() { window.location.href = sd.redirect || 'dashboard.php'; }, 600);
            return;
        }

        const fd2 = new FormData();
        fd2.append('username', user);
        fd2.append('password', pass);
        const pr = await fetch('api/auth/patient_login.php', { method: 'POST', body: fd2 });
        const pd = await pr.json();
        if (pd.status === 'success') {
            showAlert('Welcome, ' + pd.name + '! Redirecting...', 'success');
            setTimeout(function() { window.location.href = 'patient_portal.php'; }, 600);
            return;
        }

        showAlert('Incorrect username or password. Please try again.', 'error');
    } catch(err) {
        showAlert('Connection error. Use http://localhost/pms/', 'error');
    }

    btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
    btn.disabled  = false;
});
</script>
</body>
</html>
