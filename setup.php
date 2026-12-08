<?php
/**
 * setup.php — First-Time Admin Setup
 * ------------------------------------
 * Only accessible when NO active admin account exists in the database.
 * Creates the initial administrator account.
 * Once an admin exists, this page redirects to login.php for security.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// If already logged in as admin, go to admin panel
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin.php");
    exit();
}

require_once 'config/db.php';

// Block access if an admin already exists — prevents account takeover
$adminExists = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
if ($adminExists > 0) {
    header("Location: login.php");
    exit();
}

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password  = $_POST['password']       ?? '';
    $confirm   = $_POST['confirm']        ?? '';

    // Validate
    if (!$username || !$email || !$full_name || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif (!preg_match('/[\W_]/', $password)) {
        $error = 'Password must contain at least one special character (e.g. @, #, !, $).';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Double-check no admin slipped in since the page loaded
            $check = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
            if ($check > 0) {
                header("Location: login.php");
                exit();
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->prepare(
                "INSERT INTO users (username, email, full_name, password, role, is_active)
                 VALUES (?, ?, ?, ?, 'admin', 1)"
            )->execute([$username, $email, $full_name, $hash]);

            $success = true;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $error = 'That username or email is already taken.';
            } else {
                $error = 'Could not create account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Setup | HealthCare PMS</title>
<link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;background:linear-gradient(150deg,#f5f3ff 0%,#ede9fe 100%);display:flex;align-items:center;justify-content:center;font-family:'Segoe UI',system-ui,sans-serif;padding:1.5rem;}
.card{background:white;border-radius:20px;padding:2.5rem 2.2rem;width:100%;max-width:440px;box-shadow:0 8px 40px rgba(124,58,237,.12);border:1px solid #ddd6fe;}
.logo{text-align:center;margin-bottom:1.75rem;}
.logo-icon{width:64px;height:64px;border-radius:18px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;font-size:1.7rem;color:white;margin:0 auto .9rem;box-shadow:0 6px 20px rgba(124,58,237,.3);}
.logo h2{font-size:1.4rem;font-weight:800;color:#1a1a2e;}
.logo p{font-size:.88rem;color:#6b7280;margin-top:.25rem;}
.notice{background:#faf5ff;border:1px solid #ddd6fe;border-radius:10px;padding:.85rem 1rem;font-size:.85rem;color:#5b21b6;margin-bottom:1.5rem;text-align:center;}
.notice i{margin-right:.4rem;}
.form-group{margin-bottom:1rem;}
label{display:block;font-size:.82rem;font-weight:700;color:#374151;margin-bottom:.35rem;}
.input-wrap{position:relative;}
.input-wrap i.fi{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem;pointer-events:none;}
input{width:100%;padding:.65rem 1rem .65rem 2.4rem;border:1.5px solid #ddd6fe;border-radius:9px;font-size:.92rem;color:#1a2332;background:#faf5ff;outline:none;transition:border-color .2s,box-shadow .2s;}
input:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.1);background:white;}
.btn{width:100%;padding:.78rem;background:linear-gradient(135deg,#7c3aed,#5b21b6);color:white;border:none;border-radius:10px;font-size:.97rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem;box-shadow:0 4px 16px rgba(124,58,237,.3);transition:all .2s;margin-top:.5rem;}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(124,58,237,.38);}
.alert{padding:.7rem 1rem;border-radius:8px;font-size:.85rem;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;}
.alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
.alert-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;}
.pw-hint{font-size:.75rem;color:#6b7280;margin-top:4px;}
a.back{display:inline-flex;align-items:center;gap:.4rem;color:#6b7280;font-size:.85rem;font-weight:600;text-decoration:none;margin-bottom:1.25rem;transition:color .2s;}
a.back:hover{color:#7c3aed;}
</style>
</head>
<body>

<div style="width:100%;max-width:440px;">
    <a href="login.php" class="back"><i class="fas fa-arrow-left"></i> Back to Login</a>

    <div class="card">
        <div class="logo">
            <div class="logo-icon"><i class="fas fa-user-shield"></i></div>
            <h2>First-Time Setup</h2>
            <p>Create the administrator account</p>
        </div>

        <div class="notice">
            <i class="fas fa-info-circle"></i>
            This page is only available once — when no admin account exists.
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            Administrator account created! <a href="login.php" style="color:#166534;font-weight:700;">Sign in now →</a>
        </div>
        <?php else: ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label>Full Name *</label>
                <div class="input-wrap">
                    <i class="fas fa-id-card fi"></i>
                    <input type="text" name="full_name" placeholder="e.g. Yonas Dessie" required
                           value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <div class="input-wrap">
                    <i class="fas fa-user fi"></i>
                    <input type="text" name="username" placeholder="e.g. admin" required
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope fi"></i>
                    <input type="email" name="email" placeholder="admin@hospital.com" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Password *</label>
                <div class="input-wrap">
                    <i class="fas fa-lock fi"></i>
                    <input type="password" name="password" placeholder="Min 8 chars, upper, lower, number, symbol" required>
                </div>
                <p class="pw-hint">Must have uppercase, lowercase, number &amp; special character (e.g. @#!$)</p>
            </div>
            <div class="form-group">
                <label>Confirm Password *</label>
                <div class="input-wrap">
                    <i class="fas fa-lock fi"></i>
                    <input type="password" name="confirm" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn">
                <i class="fas fa-user-shield"></i> Create Administrator Account
            </button>
        </form>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
