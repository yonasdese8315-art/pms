<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Help &amp; FAQ | HealthCare PMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Inter',system-ui,sans-serif;background:#f9fafb;color:#111827;line-height:1.6;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
:root{--red:#E74C3C;--red-dark:#c0392b;--dark:#111827}

/* Nav */
.nav{position:sticky;top:0;z-index:900;background:rgba(255,255,255,.95);backdrop-filter:blur(14px);border-bottom:1px solid rgba(231,76,60,.12);box-shadow:0 2px 20px rgba(17,24,39,.08)}
.nav-inner{display:flex;align-items:center;justify-content:space-between;padding:.75rem 1.5rem;max-width:1160px;margin:0 auto}
.nav-brand{display:flex;align-items:center;gap:.6rem}
.nav-brand-icon{width:38px;height:38px;border-radius:9px;background:var(--red);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1rem}
.nav-brand-text{font-size:1.1rem;font-weight:900;color:var(--dark)}
.nav-brand-text .pms{color:var(--red)}
.nav-back{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem 1.2rem;background:var(--red);color:#fff;border-radius:9999px;font-size:.87rem;font-weight:700;transition:all .2s}
.nav-back:hover{background:var(--red-dark);transform:translateY(-1px)}

/* Hero */
.help-hero{background:linear-gradient(135deg,#fff5f5,#fff);padding:4rem 1.5rem 3rem;border-bottom:1px solid #fee2e2;text-align:center}
.help-hero h1{font-size:2.5rem;font-weight:900;color:var(--dark);margin-bottom:.75rem}
.help-hero h1 span{color:var(--red)}
.help-hero p{font-size:1rem;color:#6b7280;max-width:520px;margin:0 auto}

/* Content */
.help-content{max-width:900px;margin:0 auto;padding:3rem 1.5rem}

/* Section */
.help-section{margin-bottom:3rem}
.help-section-title{display:flex;align-items:center;gap:.75rem;font-size:1.1rem;font-weight:800;color:var(--dark);margin-bottom:1.25rem;padding-bottom:.75rem;border-bottom:2px solid #fee2e2}
.help-section-title i{width:36px;height:36px;border-radius:9px;background:#fef2f2;color:var(--red);display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0}

/* FAQ accordion */
.faq-item{background:#fff;border-radius:12px;border:1px solid #f3f4f6;margin-bottom:.75rem;overflow:hidden;transition:border-color .2s}
.faq-item:hover{border-color:#fecaca}
.faq-q{width:100%;background:none;border:none;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;cursor:pointer;font-size:.92rem;font-weight:700;color:var(--dark);text-align:left;gap:1rem;font-family:inherit}
.faq-q i.arrow{color:#9ca3af;transition:transform .25s;flex-shrink:0}
.faq-item.open .faq-q i.arrow{transform:rotate(180deg);color:var(--red)}
.faq-item.open{border-color:#fecaca}
.faq-a{display:none;padding:0 1.25rem 1rem;font-size:.88rem;color:#4b5563;line-height:1.75}
.faq-item.open .faq-a{display:block}

/* Role cards */
.role-help-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1.2rem}
.role-help-card{background:#fff;border-radius:12px;padding:1.4rem;border:1px solid #f3f4f6;transition:all .2s}
.role-help-card:hover{border-color:#fecaca;box-shadow:0 4px 16px rgba(231,76,60,.08)}
.role-help-card .rh-icon{width:44px;height:44px;border-radius:11px;background:#fef2f2;color:var(--red);display:flex;align-items:center;justify-content:center;font-size:1.1rem;margin-bottom:.9rem}
.role-help-card h4{font-size:.95rem;font-weight:800;color:var(--dark);margin-bottom:.5rem}
.role-help-card ul{list-style:none;display:flex;flex-direction:column;gap:.35rem}
.role-help-card ul li{font-size:.82rem;color:#6b7280;display:flex;align-items:flex-start;gap:.5rem}
.role-help-card ul li::before{content:'\f00c';font-family:'Font Awesome 6 Free';font-weight:900;color:var(--red);font-size:.65rem;margin-top:.2rem;flex-shrink:0}

/* Contact box */
.help-contact-box{background:var(--dark);border-radius:14px;padding:2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1.5rem}
.help-contact-box h3{font-size:1.1rem;font-weight:800;color:#f9fafb;margin-bottom:.3rem}
.help-contact-box p{font-size:.88rem;color:#9ca3af}
.help-contact-box a{display:inline-flex;align-items:center;gap:.5rem;padding:.65rem 1.4rem;background:var(--red);color:#fff;border-radius:9999px;font-size:.88rem;font-weight:700;transition:all .2s}
.help-contact-box a:hover{background:var(--red-dark);transform:translateY(-1px)}

/* Footer */
.help-footer{background:var(--dark);color:#6b7280;text-align:center;padding:1.5rem;font-size:.8rem;margin-top:3rem}
.help-footer a{color:var(--red);font-weight:600}

@media(max-width:600px){
  .help-hero h1{font-size:1.8rem}
  .help-contact-box{flex-direction:column;text-align:center}
}
</style>
</head>
<body>

<!-- Nav -->
<nav class="nav">
  <div class="nav-inner">
    <a href="index.php" class="nav-brand">
      <div class="nav-brand-icon"><i class="fas fa-heart-pulse"></i></div>
      <span class="nav-brand-text">HealthCare <span class="pms">PMS</span></span>
    </a>
    <a href="index.php" class="nav-back"><i class="fas fa-arrow-left"></i> Back to Home</a>
  </div>
</nav>

<!-- Hero -->
<div class="help-hero">
  <h1>Help &amp; <span>FAQ</span></h1>
  <p>Everything you need to know about using HealthCare PMS. Can't find your answer? Contact us directly.</p>
</div>

<!-- Content -->
<div class="help-content">

  <!-- Getting Started -->
  <div class="help-section">
    <div class="help-section-title">
      <i class="fas fa-rocket"></i>
      Getting Started
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How do I access HealthCare PMS?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Open your browser and go to <strong>http://localhost/pms/</strong>. The homepage will load. Click the <strong>Login</strong> button in the top-right corner to sign in. If you are a new patient, click <strong>Register as Patient</strong> in the login popup.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How do I register as a patient?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Click the <strong>Login</strong> button on the homepage, then switch to the <strong>Register as Patient</strong> tab. Fill in your Full Name, Username, Phone Number, Gender, and Password. Click <strong>Register &amp; Get My ID</strong>. Your Patient ID will be shown immediately — save it, you will need it to log in.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        I forgot my password. What do I do?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Click the <strong>Login</strong> button, then click <strong>Forgot password?</strong> below the Sign In button. Enter your registered email address and follow the instructions sent to reset your password.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        What does "Patient ID" mean?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Your Patient ID is a unique number (e.g. <strong>#00042</strong>) assigned to you when you register. It identifies your medical records, appointments, and billing in the system. Keep it safe — you may need it when visiting the hospital.
      </div>
    </div>
  </div>

  <!-- Patient Portal -->
  <div class="help-section">
    <div class="help-section-title">
      <i class="fas fa-user-injured"></i>
      Patient Portal
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        What can I do in the Patient Portal?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        After logging in as a patient you can: view your upcoming appointments, check your bills and payment status in ETB, see your prescriptions and whether they have been dispensed, view your lab test results, update your phone number and address, and submit complaints to the hospital administration.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How do I view my bills?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Log in to the Patient Portal and click <strong>My Payments</strong> in the left sidebar. All your invoices will be listed with their amount in ETB, status (Pending / Paid), and date. You cannot pay online — payment is made at the hospital reception desk.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How do I see my prescriptions?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        In the Patient Portal, click <strong>My Prescriptions</strong> in the sidebar. You will see all prescriptions written by your doctor, the medicines listed, and whether they have been dispensed by the pharmacist. Note: prescriptions are only dispensed after your invoice is marked as paid.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How do I submit a complaint?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        In the Patient Portal, click <strong>My Complaints</strong> in the sidebar. Fill in the Subject and Message fields and click <strong>Submit Complaint</strong>. The hospital administrator will review your complaint and reply. You can track the status (Open, In Review, Resolved, Closed) from the same page.
      </div>
    </div>
  </div>

  <!-- Staff -->
  <div class="help-section">
    <div class="help-section-title">
      <i class="fas fa-users-cog"></i>
      Staff Roles &amp; Access
    </div>

    <div class="role-help-grid">
      <div class="role-help-card">
        <div class="rh-icon"><i class="fas fa-user-md"></i></div>
        <h4>Doctor</h4>
        <ul>
          <li>Write &amp; update medical records</li>
          <li>Issue prescriptions</li>
          <li>Request lab tests</li>
          <li>Book patient appointments</li>
          <li>View emergency cases</li>
        </ul>
      </div>
      <div class="role-help-card">
        <div class="rh-icon"><i class="fas fa-concierge-bell"></i></div>
        <h4>Receptionist</h4>
        <ul>
          <li>View patient records</li>
          <li>Register emergency admissions</li>
          <li>Manage room assignments</li>
          <li>Create &amp; manage billing in ETB</li>
          <li>Mark invoices as paid</li>
        </ul>
      </div>
      <div class="role-help-card">
        <div class="rh-icon"><i class="fas fa-pills"></i></div>
        <h4>Pharmacist</h4>
        <ul>
          <li>View pending prescriptions</li>
          <li>Dispense medicines after payment</li>
          <li>Manage medicine inventory</li>
          <li>Track stock levels</li>
        </ul>
      </div>
      <div class="role-help-card">
        <div class="rh-icon"><i class="fas fa-flask"></i></div>
        <h4>Lab Technician</h4>
        <ul>
          <li>View doctor-requested tests</li>
          <li>Start tests after payment confirmed</li>
          <li>Upload diagnostic results</li>
          <li>Update test status in real time</li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Billing -->
  <div class="help-section">
    <div class="help-section-title">
      <i class="fas fa-file-invoice-dollar"></i>
      Billing &amp; Payments (ETB)
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        How does billing work?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        The receptionist creates an invoice for each service (consultation, lab test, prescription, room, emergency). All amounts are in <strong>Ethiopian Birr (ETB)</strong>. The patient pays at the reception desk. Once payment is confirmed, the receptionist marks the invoice as <strong>Paid</strong>, which unlocks the pharmacist to dispense medicines and the lab technician to start tests.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        Why can't the pharmacist dispense my medicine yet?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Medicines are only dispensed after your invoice is marked as <strong>Paid</strong> by the receptionist. Please pay at the reception desk and ask them to confirm your payment in the system. Once marked paid, the pharmacist will be able to dispense your prescription.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        Can I pay online?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Currently, all payments are made in person at the hospital reception desk in Ethiopian Birr (ETB). Online payment is not yet supported. You can view your invoice amount in the Patient Portal before visiting.
      </div>
    </div>
  </div>

  <!-- Technical -->
  <div class="help-section">
    <div class="help-section-title">
      <i class="fas fa-wrench"></i>
      Technical Issues
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        The page says "Connection error" when I try to log in.
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Make sure you are accessing the system through the correct URL: <strong>http://localhost/pms/</strong>. Do not open the files directly by double-clicking them — the system requires a web server (XAMPP) to be running. If XAMPP is running and you still see this error, contact your system administrator.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        I registered but cannot log in.
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Make sure you are using the <strong>username</strong> you chose during registration (not your name or phone number). Passwords are case-sensitive. If you still cannot log in, use the <strong>Forgot Password</strong> link on the login page.
      </div>
    </div>

    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(this)">
        Who do I contact for system administration issues?
        <i class="fas fa-chevron-down arrow"></i>
      </button>
      <div class="faq-a">
        Contact the hospital's system administrator. Staff accounts are created by the admin — if you are a new staff member, ask your administrator to create your account. Patients can self-register from the homepage.
      </div>
    </div>
  </div>

  <!-- Still need help -->
  <div class="help-contact-box">
    <div>
      <h3><i class="fas fa-headset" style="color:var(--red);margin-right:.5rem;"></i> Still need help?</h3>
      <p>Our team is available Mon–Sat 8AM–8PM. Emergency line is open 24/7.</p>
    </div>
    <a href="index.php#contact"><i class="fas fa-phone-alt"></i> Contact Us</a>
  </div>

</div><!-- /.help-content -->

<footer class="help-footer">
  &copy; 2026 HealthCare PMS Ethiopia &mdash; Bahir Dar Branch &nbsp;|&nbsp;
  <a href="index.php">Home</a> &nbsp;|&nbsp;
  <a href="login.php">Login</a>
</footer>

<script>
function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  const isOpen = item.classList.contains('open');
  // Close all
  document.querySelectorAll('.faq-item.open').forEach(function(el) { el.classList.remove('open'); });
  // Open clicked if it was closed
  if (!isOpen) item.classList.add('open');
}
</script>
</body>
</html>
