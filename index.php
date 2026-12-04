<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id']))    { header("Location: dashboard.php");     exit(); }
if (isset($_SESSION['patient_id'])) { header("Location: patient_portal.php"); exit(); }
require_once 'config/db.php';
$adminExists = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
<title>HealthCare PMS | Patient Management System &mdash; Bahir Dar, Ethiopia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ── Reset & Base ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Inter',system-ui,-apple-system,sans-serif;background:#f0f9ff;color:#1a2332;line-height:1.6;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
img{max-width:100%}
button{font-family:inherit}

/* ── Variables ── */
:root{
  --red:#E74C3C;
  --red-dark:#c0392b;
  --red-light:#fef2f2;
  --dark:#111827;
  --sky:#f0f9ff;
  --white:#ffffff;
  --shadow-sm:0 2px 8px rgba(17,24,39,.07);
  --shadow-md:0 4px 20px rgba(17,24,39,.1);
  --shadow-lg:0 8px 32px rgba(17,24,39,.14);
  --radius:12px;
  --radius-lg:18px;
}

/* ── Utility ── */
.container{max-width:1100px;margin:0 auto;padding:0 1.25rem}
.text-center{text-align:center}
.section-tag{display:inline-flex;align-items:center;gap:.4rem;background:#fef2f2;color:var(--red);padding:.25rem .75rem;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:.75rem;border:1px solid #fecaca}
.section-heading{font-size:1.75rem;font-weight:800;color:var(--dark);line-height:1.2;margin-bottom:.5rem}
.section-sub{font-size:.88rem;color:#4a6080;max-width:520px;margin:0 auto 2rem;line-height:1.7}

/* ── Sticky Nav ── */
.nav{position:sticky;top:0;z-index:900;background:var(--dark);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:2px solid var(--red);box-shadow:0 2px 20px rgba(0,0,0,.35)}
.nav-inner{display:flex;align-items:center;justify-content:space-between;padding:.55rem 1.25rem;max-width:1100px;margin:0 auto}
.nav-brand{display:flex;align-items:center;gap:.5rem;text-decoration:none}
.nav-brand-icon{width:34px;height:34px;border-radius:8px;background:var(--red);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.95rem;flex-shrink:0}
.nav-brand-text{font-size:1rem;font-weight:900;color:#f9fafb;letter-spacing:-.01em;line-height:1}
.nav-brand-text .pms{color:var(--red)}
.nav-links{display:flex;align-items:center;gap:1.6rem;list-style:none}
.nav-links a{font-size:.82rem;font-weight:600;color:#9ca3af;transition:color .2s;padding:.2rem 0;border-bottom:2px solid transparent}
.nav-links a:hover,.nav-links a.active{color:#fff;border-bottom-color:var(--red)}
.nav-actions{display:flex;gap:.6rem;align-items:center}
.btn-login{padding:.42rem 1.1rem;background:var(--red);color:#fff;border-radius:9999px;font-size:.8rem;font-weight:700;border:none;transition:all .2s;display:inline-flex;align-items:center;gap:.35rem;cursor:pointer;letter-spacing:.01em;box-shadow:0 2px 10px rgba(231,76,60,.3)}
.btn-login:hover{background:var(--red-dark);transform:translateY(-1px);box-shadow:0 4px 16px rgba(231,76,60,.4)}
.nav-hamburger{display:none;background:none;border:none;cursor:pointer;font-size:1.2rem;color:#f9fafb;padding:.2rem;line-height:1}

/* ── Mobile Drawer ── */
.mobile-nav{display:none;position:fixed;inset:0;z-index:1000}
.mobile-nav.open{display:block}
.mob-overlay{position:absolute;inset:0;background:rgba(17,24,39,.45);backdrop-filter:blur(4px)}
.mob-drawer{position:absolute;top:0;right:0;bottom:0;width:290px;background:#fff;padding:1.5rem;display:flex;flex-direction:column;gap:.5rem;box-shadow:-8px 0 40px rgba(17,24,39,.18);overflow-y:auto}
.mob-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid #f3f4f6}
.mob-close{background:none;border:none;font-size:1.3rem;color:#6b7280;cursor:pointer;padding:.25rem}
.mob-link{font-size:.97rem;font-weight:600;color:var(--dark);padding:.75rem .5rem;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:.75rem;transition:color .2s}
.mob-link i{width:20px;text-align:center;color:var(--red)}
.mob-link:hover{color:var(--red)}
.mob-btn{margin-top:1rem;padding:.85rem;background:var(--red);color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.6rem;box-shadow:0 4px 14px rgba(231,76,60,.3);transition:all .2s}
.mob-btn:hover{background:var(--red-dark);transform:translateY(-1px)}

/* ── Hero ── */
.hero{position:relative;display:flex;align-items:center;min-height:calc(100vh - 56px);overflow:hidden;padding:0}
.hero-bg{position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=1600&q=90&auto=format&fit=crop') center/cover no-repeat;z-index:0}
.hero-bg::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(255,245,245,.82) 0%,rgba(255,240,240,.65) 50%,rgba(255,255,255,.30) 100%)}
.hero-inner{max-width:820px;margin:0 auto;width:100%;display:flex;align-items:center;justify-content:center;padding:4rem 2rem 3rem;position:relative;z-index:1}
.hero-text{text-align:center;width:100%}
.hero-eyebrow{display:inline-flex;align-items:center;gap:.45rem;background:rgba(231,76,60,.12);border:1px solid rgba(231,76,60,.35);color:#c0392b;padding:.4rem 1.1rem;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;margin-bottom:1.2rem;font-family:'Inter',sans-serif}
.hero h1{font-size:3.2rem;font-weight:900;color:#111827;line-height:1.05;margin-bottom:.9rem;letter-spacing:-.04em;text-shadow:0 2px 12px rgba(255,255,255,.6);font-family:'Plus Jakarta Sans',sans-serif}
.hero h1 span{color:var(--red);display:block;font-style:italic}
.hero-divider{width:56px;height:4px;background:linear-gradient(90deg,var(--red),#ff6b5b);border-radius:2px;margin:0 auto 1.1rem;opacity:1}
.hero-desc{font-size:.95rem;color:#374151;line-height:1.85;margin:0 auto 1.8rem;max-width:500px;font-weight:400;font-family:'Inter',sans-serif;text-shadow:0 1px 4px rgba(255,255,255,.6)}
.hero-cta{display:flex;gap:.9rem;flex-wrap:wrap;align-items:center;justify-content:center}
.cta-btn-primary{padding:.8rem 2rem;background:var(--red);color:#fff;border-radius:10px;font-size:.92rem;font-weight:700;box-shadow:0 4px 22px rgba(231,76,60,.45);display:inline-flex;align-items:center;gap:.45rem;transition:all .25s;border:none;cursor:pointer;letter-spacing:.02em}
.cta-btn-primary:hover{background:var(--red-dark);transform:translateY(-2px);box-shadow:0 10px 30px rgba(231,76,60,.6)}
.cta-btn-outline{padding:.8rem 2rem;background:rgba(255,255,255,.55);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);color:#111827;border-radius:10px;font-size:.92rem;font-weight:700;border:2px solid rgba(17,24,39,.2);display:inline-flex;align-items:center;gap:.45rem;transition:all .25s;cursor:pointer}
.cta-btn-outline:hover{background:rgba(255,255,255,.8);border-color:rgba(17,24,39,.4);transform:translateY(-2px)}
/* Hero stat badges */
.hero-badges{display:flex;flex-direction:column;gap:1rem;align-items:stretch}
.hero-badge{background:rgba(255,255,255,.08);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.15);border-radius:14px;padding:1rem 1.4rem;transition:all .25s;cursor:default;text-align:center}
.hero-badge:hover{background:rgba(255,255,255,.13);border-color:rgba(255,255,255,.25);transform:translateX(5px)}
.hero-badge-text strong{display:block;font-size:1rem;font-weight:800;color:#f1f5f9;line-height:1.1;margin-bottom:.25rem}
.hero-badge-text span{font-size:.8rem;color:#e2e8f0;line-height:1.4}

/* ── Hero Visual ── */
.hero-visual{display:flex;flex-direction:column;gap:1.1rem}
.hv-stats-card{background:#fff;border-radius:var(--radius-lg);padding:1.5rem 1.6rem;box-shadow:var(--shadow-md);border:1px solid #e5e7eb}
.hv-stats-grid{display:grid;grid-template-columns:1fr 1fr;gap:.9rem}
.hv-stat-item{text-align:center;padding:.9rem;border-radius:10px}
.hv-stat-item .sv-num{font-size:1.6rem;font-weight:900;display:block;line-height:1}
.hv-stat-item .sv-lbl{font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-top:.3rem;display:block;color:#6b7280}
.hv-stat-blue{background:#eff6ff;border:1px solid #bfdbfe}
.hv-stat-blue .sv-num{color:#1d4ed8}
.hv-stat-green{background:#f0fdf4;border:1px solid #bbf7d0}
.hv-stat-green .sv-num{color:#15803d}
.hv-stat-amber{background:#fffbeb;border:1px solid #fde68a}
.hv-stat-amber .sv-num{color:#b45309}
.hv-stat-teal{background:#f0fdfa;border:1px solid #99f6e4}
.hv-stat-teal .sv-num{color:#0f766e}
.hv-location-card{background:var(--dark);border-radius:var(--radius-lg);padding:1.2rem 1.5rem;display:flex;align-items:center;gap:1rem;box-shadow:0 4px 20px rgba(17,24,39,.22)}
.hv-loc-icon{width:44px;height:44px;border-radius:11px;background:rgba(231,76,60,.2);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.hv-loc-text p{color:#9ca3af;font-size:.82rem;line-height:1.6}
.hv-loc-text strong{color:#f9fafb;font-size:.9rem}

.hero-scroll{position:absolute;bottom:2rem;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:.4rem;color:rgba(17,24,39,.5);font-size:.7rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;z-index:2;animation:scrollBounce 2s infinite}
@keyframes scrollBounce{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(6px)}}
.hero-scroll i{font-size:1rem;color:rgba(17,24,39,.4)}

/* ── Stats Bar ── */
.stats-bar{background:#ffffff;padding:2rem 1.25rem;border-top:4px solid var(--red);border-bottom:1px solid #e5e7eb;box-shadow:0 4px 20px rgba(0,0,0,.06)}
.stats-bar-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:repeat(4,1fr);gap:0;text-align:center}
.stat-item{padding:1.2rem 1.5rem;border-right:1px solid #e5e7eb;display:flex;flex-direction:column;align-items:center;gap:.7rem}
.stat-item:last-child{border-right:none}
.stat-item .stat-num{font-size:2.4rem;font-weight:900;line-height:1;display:block;font-family:'Plus Jakarta Sans',sans-serif;letter-spacing:-.02em}
.stat-item:nth-child(1) .stat-num{color:#E74C3C}
.stat-item:nth-child(2) .stat-num{color:#0891b2}
.stat-item:nth-child(3) .stat-num{color:#16a34a}
.stat-item:nth-child(4) .stat-num{color:#7c3aed}
.stat-item .stat-num span{opacity:.85}
.stat-item .stat-lbl{font-size:.67rem;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.14em;display:block}

/* ── Services (Patient-facing) ── */
.services{padding:4rem 1.25rem;background:#fff}
.svc-nav{display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem;margin-bottom:1.6rem}
.svc-nav-btn{display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .95rem;border-radius:9999px;font-size:.77rem;font-weight:700;border:2px solid #e5e7eb;background:#fff;color:#6b7280;cursor:pointer;transition:all .2s;letter-spacing:.01em}
.svc-nav-btn i{font-size:.78rem}
.svc-nav-btn:hover{border-color:var(--red);color:var(--red)}
.svc-nav-btn.active{background:var(--red);border-color:var(--red);color:#fff;box-shadow:0 3px 10px rgba(231,76,60,.28)}
.svc-panel{display:none}
.svc-panel.active{display:block}
.svc-panel-inner{display:grid;grid-template-columns:1fr 1.1fr;gap:2.5rem;align-items:center}
.svc-panel-img{border-radius:var(--radius-lg);overflow:hidden;background:linear-gradient(135deg,#fef2f2,#fff0f0);display:flex;align-items:center;justify-content:center;min-height:240px;border:2px solid #fecaca;position:relative}
.svc-panel-icon-bg{font-size:5.5rem;opacity:.12;position:absolute;color:var(--red)}
.svc-panel-icon-fg{font-size:3.5rem;color:var(--red);position:relative;z-index:1;filter:drop-shadow(0 6px 18px rgba(231,76,60,.22))}
.svc-panel-content{}
.svc-panel-tag{display:inline-flex;align-items:center;gap:.35rem;background:#fef2f2;color:var(--red);padding:.22rem .7rem;border-radius:20px;font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:.7rem;border:1px solid #fecaca}
.svc-panel-content h3{font-size:1.35rem;font-weight:900;color:var(--dark);line-height:1.2;margin-bottom:.6rem}
.svc-panel-content p{font-size:.85rem;color:#4a6080;line-height:1.7;margin-bottom:1.1rem}
.svc-features{list-style:none;display:flex;flex-direction:column;gap:.45rem;margin-bottom:1.2rem}
.svc-features li{display:flex;align-items:flex-start;gap:.6rem;font-size:.82rem;color:#374151;line-height:1.45}
.svc-features li::before{content:'✓';color:#16a34a;font-weight:900;flex-shrink:0;margin-top:.05rem;font-size:.8rem}
.svc-cta-row{display:flex;gap:.6rem;flex-wrap:wrap}
.svc-btn-primary{padding:.52rem 1.1rem;background:var(--red);color:#fff;border-radius:8px;font-size:.82rem;font-weight:700;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(231,76,60,.28);transition:all .2s}
.svc-btn-primary:hover{background:var(--red-dark);transform:translateY(-1px)}
.svc-btn-ghost{padding:.52rem 1.1rem;background:transparent;color:var(--red);border-radius:8px;font-size:.82rem;font-weight:700;border:2px solid #fecaca;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:all .2s}
.svc-btn-ghost:hover{background:#fef2f2;border-color:var(--red)}

/* ── Contact ── */
.contact{padding:4rem 1.25rem;background:linear-gradient(160deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%)}
.contact .section-tag{background:rgba(231,76,60,.15);color:#f87171;border:1px solid rgba(231,76,60,.3)}
.contact-grid{display:grid;grid-template-columns:1.2fr 1fr;gap:2rem;align-items:start;max-width:960px;margin:0 auto}
.map-wrap{border-radius:var(--radius-lg);overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.3);border:3px solid rgba(255,255,255,.1)}
.map-wrap iframe{display:block;width:100%;height:340px;border:none}
.contact-info-card{background:rgba(255,255,255,.05);border-radius:var(--radius-lg);padding:1.75rem;box-shadow:0 8px 32px rgba(0,0,0,.2);border:1px solid rgba(255,255,255,.1);backdrop-filter:blur(8px)}
.contact-info-card h3{font-size:1rem;font-weight:800;color:#f9fafb;margin-bottom:1.2rem;display:flex;align-items:center;gap:.5rem;padding-bottom:.9rem;border-bottom:1px solid rgba(255,255,255,.08)}
.contact-info-card h3 i{color:var(--red);font-size:1.1rem}
.ci-item{display:flex;align-items:flex-start;gap:.8rem;margin-bottom:1rem}
.ci-icon{width:34px;height:34px;border-radius:9px;background:rgba(231,76,60,.15);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0;margin-top:.1rem}
.ci-text h4{font-size:.65rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.25rem}
.ci-text p,.ci-text a{font-size:.85rem;color:#e5e7eb;line-height:1.55}
.ci-text a{color:#f87171;font-weight:600}
.ci-text a:hover{color:#fca5a5}
.ci-divider{border:none;border-top:1px solid rgba(255,255,255,.07);margin:1rem 0}

/* ── Footer ── */
footer{background:#0a0f1a;color:#6b7280;padding:3rem 1.25rem 1.25rem}
.footer-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:2.2fr 1fr 1fr 1.3fr;gap:2rem;padding-bottom:2rem;border-bottom:1px solid rgba(255,255,255,.06)}
.footer-brand-name{font-size:1rem;font-weight:900;color:#f9fafb;display:flex;align-items:center;gap:.6rem;margin-bottom:.65rem;font-family:'Plus Jakarta Sans',sans-serif}
.footer-brand-name .pms{color:var(--red)}
.footer-brand-icon{width:32px;height:32px;border-radius:8px;background:var(--red);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.9rem}
.footer-tagline{font-size:.78rem;line-height:1.7;color:#6b7280;max-width:230px;margin-bottom:1rem}
.footer-social{display:flex;gap:.5rem;margin-top:.5rem}
.social-btn{width:32px;height:32px;border-radius:8px;background:rgba(255,255,255,.06);color:#6b7280;display:flex;align-items:center;justify-content:center;font-size:.8rem;transition:all .2s;border:1px solid rgba(255,255,255,.06)}
.social-btn:hover{background:var(--red);color:#fff;transform:translateY(-2px);border-color:var(--red)}
.footer-col h4{font-size:.68rem;font-weight:800;color:#e5e7eb;margin-bottom:.85rem;text-transform:uppercase;letter-spacing:.1em}
.footer-col ul{list-style:none;display:flex;flex-direction:column;gap:.5rem}
.footer-col ul a{font-size:.78rem;color:#6b7280;transition:color .2s;display:flex;align-items:center;gap:.4rem}
.footer-col ul a:hover{color:#f9fafb}
.footer-contact-item{display:flex;align-items:flex-start;gap:.5rem;margin-bottom:.6rem}
.footer-contact-item i{color:var(--red);margin-top:.15rem;font-size:.75rem;flex-shrink:0}
.footer-contact-item span{font-size:.78rem;color:#6b7280;line-height:1.5}
.footer-bottom{max-width:1100px;margin:1.25rem auto 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.6rem;font-size:.74rem;color:#4b5563;padding-top:.5rem}
.footer-bottom a{color:var(--red);font-weight:600}
.footer-bottom a:hover{text-decoration:underline}

/* ── Login Modal ── */
.modal-overlay{display:none;position:fixed;inset:0;z-index:2000;background:rgba(17,24,39,.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:flex-start;justify-content:center;padding:1rem;overflow-y:auto}
.modal-overlay.active{display:flex}
.modal-box{background:#fff;border-radius:20px;width:100%;max-width:440px;box-shadow:0 24px 64px rgba(17,24,39,.25);overflow:visible;animation:modalIn .25s ease;margin:auto}
@keyframes modalIn{from{opacity:0;transform:translateY(-16px) scale(.97)}to{opacity:1;transform:none}}
.modal-header{padding:1.6rem 1.8rem 0;display:flex;align-items:flex-start;justify-content:space-between}
.modal-brand{display:flex;align-items:center;gap:.65rem}
.modal-brand-icon{width:40px;height:40px;border-radius:10px;background:var(--red);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.05rem}
.modal-brand-text h3{font-size:1rem;font-weight:800;color:var(--dark);line-height:1}
.modal-brand-text p{font-size:.78rem;color:#6b7280;margin-top:.15rem}
.modal-close{background:none;border:none;font-size:1.2rem;color:#9ca3af;cursor:pointer;padding:.25rem;transition:color .2s;line-height:1}
.modal-close:hover{color:var(--dark)}
.modal-tabs{display:flex;gap:0;margin:1.2rem 1.8rem 0;border-bottom:2px solid #f3f4f6}
.modal-tab{flex:1;padding:.65rem .4rem;font-size:.82rem;font-weight:700;color:#6b7280;background:none;border:none;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s;letter-spacing:.01em;white-space:nowrap}
.modal-tab.active{color:var(--red);border-bottom-color:var(--red)}
.modal-body{padding:1.5rem 1.8rem 1.8rem}
.modal-panel{display:none}
.modal-panel.active{display:block}
.form-group{margin-bottom:1.1rem}
.form-group label{display:block;font-size:.82rem;font-weight:700;color:#374151;margin-bottom:.4rem;letter-spacing:.01em}
.form-group .input-wrap{position:relative}
.form-group input,.form-group select{width:100%;padding:.7rem 1rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.9rem;color:var(--dark);background:#f9fafb;transition:border-color .2s,box-shadow .2s;outline:none;font-family:inherit}
.form-group input:focus,.form-group select:focus{border-color:var(--red);box-shadow:0 0 0 3px rgba(231,76,60,.1);background:#fff}
.pw-toggle{position:absolute;right:.85rem;top:50%;transform:translateY(-50%);background:none;border:none;color:#9ca3af;cursor:pointer;font-size:.95rem;padding:4px;transition:color .2s;z-index:10;line-height:1}
.pw-toggle:hover{color:var(--red)}
.form-group .input-wrap{position:relative}
.form-group .input-wrap input[type="password"],.form-group .input-wrap input[type="text"]{padding-right:2.8rem;position:relative;z-index:0}
.btn-submit{width:100%;padding:.8rem;background:var(--red);color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem;box-shadow:0 4px 14px rgba(231,76,60,.3);transition:all .2s;letter-spacing:.01em;margin-top:.3rem}
.btn-submit:hover{background:var(--red-dark);transform:translateY(-1px);box-shadow:0 6px 20px rgba(231,76,60,.4)}
.btn-submit:disabled{opacity:.65;cursor:not-allowed;transform:none}
.form-footer{text-align:center;margin-top:.9rem;font-size:.82rem;color:#6b7280}
.form-footer a{color:var(--red);font-weight:600}
.form-footer a:hover{text-decoration:underline}
.form-msg{padding:.65rem .9rem;border-radius:8px;font-size:.83rem;font-weight:600;margin-bottom:1rem;display:none}
.form-msg.error{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;display:block}
.form-msg.success{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;display:block}
.admin-setup-notice{background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1px solid #fde68a;border-radius:12px;padding:1.2rem;margin-bottom:1.2rem}
.admin-setup-notice h4{font-size:.9rem;font-weight:800;color:#92400e;margin-bottom:.4rem;display:flex;align-items:center;gap:.5rem}
.admin-setup-notice p{font-size:.82rem;color:#78350f;line-height:1.6}
.btn-setup{display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.8rem;background:linear-gradient(135deg,#d97706,#b45309);color:#fff;border:none;border-radius:10px;font-size:.93rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(180,83,9,.3);transition:all .2s;margin-top:.8rem;text-decoration:none}
.btn-setup:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(180,83,9,.4)}

/* ── Responsive ── */
@media(max-width:1100px){
  .trust-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:900px){
  .nav-links{display:none}
  .nav-hamburger{display:block}
  .hero-inner{grid-template-columns:1fr;text-align:center;padding:3.5rem 1.5rem;gap:2rem}
  .hero-text{text-align:center}
  .hero-eyebrow{margin:0 auto 1rem}
  .hero-desc{margin:0 auto 1.6rem}
  .hero-cta{justify-content:center}
  .hero-badges{flex-direction:row;flex-wrap:wrap;justify-content:center;gap:.75rem}
  .hero-badge{min-width:calc(50% - .4rem);flex:1}
  .hero h1{font-size:2.3rem}
  .contact-grid{grid-template-columns:1fr;max-width:480px}
  .footer-inner{grid-template-columns:1fr 1fr}
  .svc-panel-inner{grid-template-columns:1fr}
  .svc-panel-img{min-height:180px}
}
@media(max-width:600px){
  .hero{padding:2rem 1rem}
  .hero h1{font-size:1.9rem}
  .section-heading{font-size:1.35rem}
  .footer-inner{grid-template-columns:1fr}
  .footer-bottom{flex-direction:column;text-align:center}
  .trust-grid{grid-template-columns:1fr}
  .contact-grid{grid-template-columns:1fr}
  .hero-cta{flex-direction:column}
  .cta-btn-primary,.cta-btn-outline{justify-content:center}
  .svc-panel-img{min-height:150px}
  .svc-panel-content h3{font-size:1.15rem}
  .svc-nav-btn{font-size:.72rem;padding:.35rem .75rem}
  .loc-info-grid{grid-template-columns:1fr !important}
}
</style>
</head>
<body>

<!-- ══ STICKY NAV ══ -->
<nav class="nav" id="mainNav">
  <div class="nav-inner">
    <a href="index.php" class="nav-brand">
      <div class="nav-brand-icon"><i class="fas fa-heart-pulse"></i></div>
      <div>
        <span class="nav-brand-text">HealthCare <span class="pms">PMS</span></span>
      </div>
    </a>
    <ul class="nav-links">
      <li><a href="index.php" id="nav-home">Home</a></li>
      <li><a href="#about"    id="nav-about">About</a></li>
      <li><a href="#services" id="nav-services">Services</a></li>
      <li><a href="#location" id="nav-contact nav-location">Contact & Location</a></li>
      <li><a href="help.php"  id="nav-help">Help</a></li>
    </ul>
    <div class="nav-actions">
      <button class="btn-login" onclick="openModal()">Login</button>
      <button class="nav-hamburger" id="hamburgerBtn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
    </div>
  </div>
</nav>

<!-- ══ MOBILE DRAWER ══ -->
<div class="mobile-nav" id="mobileNav">
  <div class="mob-overlay" id="mobOverlay"></div>
  <div class="mob-drawer">
    <div class="mob-header">
      <div style="display:flex;align-items:center;gap:.6rem;">
        <img src="assets/img/logo.svg" alt="HealthCare PMS" style="height:34px;width:auto;">
      </div>
      <button class="mob-close" id="mobClose"><i class="fas fa-times"></i></button>
    </div>
    <a href="index.php"  class="mob-link" onclick="closeMobileNav()"><i class="fas fa-home"></i> Home</a>
    <a href="#about"     class="mob-link" onclick="closeMobileNav()"><i class="fas fa-info-circle"></i> About</a>
    <a href="#services"  class="mob-link" onclick="closeMobileNav()"><i class="fas fa-th-large"></i> Services</a>
    <a href="#location"  class="mob-link" onclick="closeMobileNav()"><i class="fas fa-map-marker-alt"></i> Contact &amp; Location</a>
    <a href="help.php"   class="mob-link" onclick="closeMobileNav()"><i class="fas fa-question-circle"></i> Help</a>
    <button class="mob-btn" onclick="closeMobileNav(); openModal();"><i class="fas fa-sign-in-alt"></i> Login to Portal</button>
  </div>
</div>

<!-- ══ HERO ══ -->
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="hero-inner">

    <!-- Left: Text -->
    <div class="hero-text">
      <div class="hero-eyebrow"><i class="fas fa-hospital-alt"></i> Bahir Dar, Ethiopia</div>
      <h1>Your Health is<br><span>Our Priority.</span></h1>
      <div class="hero-divider"></div>
      <p class="hero-desc">
        A unified digital platform for patient records, appointments,
        prescriptions, lab results, and billing — built for Bahir Dar.
      </p>
      <div class="hero-cta">
        <button class="cta-btn-primary" onclick="openModal()">
          <i class="fas fa-sign-in-alt"></i> Login to Portal
        </button>
        <a href="#services" class="cta-btn-outline">
          <i class="fas fa-th-large"></i> Our Services
        </a>
      </div>
    </div>

    <!-- Right: Feature badges removed -->

  </div>
  <div class="hero-scroll"><i class="fas fa-chevron-down"></i> Scroll</div>
</section>

<!-- ══ STATS BAR ══ -->
<div class="stats-bar">
  <div class="stats-bar-inner">
    <div class="stat-item">
      <span class="stat-num">7+</span>
      <span class="stat-lbl">System Modules</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">24/7</span>
      <span class="stat-lbl">Emergency Service</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">100%</span>
      <span class="stat-lbl">Paperless Records</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">ETB</span>
      <span class="stat-lbl">Billing in Birr</span>
    </div>
  </div>
</div>

<!-- ══ ABOUT ══ -->
<section id="about" style="padding:4rem 1.25rem;background:#f8fafc;border-bottom:1px solid #e5e7eb;">
  <div style="max-width:1100px;margin:0 auto;">
    <!-- Section divider line -->
    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:2.5rem;">
      <div style="height:3px;width:48px;background:linear-gradient(90deg,#E74C3C,#f97316);border-radius:2px;flex-shrink:0;"></div>
      <div style="height:1px;flex:1;background:#e5e7eb;"></div>
      <div style="height:3px;width:24px;background:#fecaca;border-radius:2px;flex-shrink:0;"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:center;">
    <!-- Left: Text -->
    <div>
      <div class="section-tag" style="margin-bottom:.9rem;"><i class="fas fa-hospital-alt"></i> About Us</div>
      <h2 class="section-heading" style="margin-bottom:1rem;">HealthCare PMS<br>Bahir Dar, Ethiopia</h2>
      <p style="font-size:.92rem;color:#4a6080;line-height:1.85;margin-bottom:1.2rem;">
        HealthCare PMS is a comprehensive digital hospital management system serving patients and medical staff in Bahir Dar, Amhara Region. We unify every aspect of hospital operations — from patient registration and appointments to lab results, prescriptions, and billing — into one secure platform.
      </p>
      <p style="font-size:.92rem;color:#4a6080;line-height:1.85;margin-bottom:1.5rem;">
        Our mission is to make quality healthcare more accessible, efficient, and transparent for every patient and provider in Ethiopia.
      </p>
      <div style="display:flex;flex-wrap:wrap;gap:.75rem;">
        <div style="display:flex;align-items:center;gap:.5rem;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .9rem;">
          <i class="fas fa-shield-alt" style="color:#E74C3C;font-size:.85rem;"></i>
          <span style="font-size:.8rem;font-weight:600;color:#374151;">Role-Based Access</span>
        </div>
        <div style="display:flex;align-items:center;gap:.5rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.5rem .9rem;">
          <i class="fas fa-lock" style="color:#16a34a;font-size:.85rem;"></i>
          <span style="font-size:.8rem;font-weight:600;color:#374151;">Secure &amp; Private</span>
        </div>
        <div style="display:flex;align-items:center;gap:.5rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:.5rem .9rem;">
          <i class="fas fa-coins" style="color:#1d4ed8;font-size:.85rem;"></i>
          <span style="font-size:.8rem;font-weight:600;color:#374151;">ETB Billing</span>
        </div>
        <div style="display:flex;align-items:center;gap:.5rem;background:#fdf4ff;border:1px solid #e9d5ff;border-radius:8px;padding:.5rem .9rem;">
          <i class="fas fa-mobile-alt" style="color:#7c3aed;font-size:.85rem;"></i>
          <span style="font-size:.8rem;font-weight:600;color:#374151;">Patient Portal</span>
        </div>
      </div>
    </div>
    <!-- Right: Stats cards -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
      <div style="background:white;border-radius:14px;padding:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #f1f5f9;text-align:center;">
        <div style="font-size:2rem;margin-bottom:.5rem;">🏥</div>
        <div style="font-size:.85rem;font-weight:700;color:#111827;margin-bottom:.25rem;">Outpatient &amp; Inpatient</div>
        <div style="font-size:.75rem;color:#6b7280;">Full consultation management</div>
      </div>
      <div style="background:white;border-radius:14px;padding:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #f1f5f9;text-align:center;">
        <div style="font-size:2rem;margin-bottom:.5rem;">🧪</div>
        <div style="font-size:.85rem;font-weight:700;color:#111827;margin-bottom:.25rem;">Lab &amp; Pharmacy</div>
        <div style="font-size:.75rem;color:#6b7280;">Digital results &amp; dispensing</div>
      </div>
      <div style="background:white;border-radius:14px;padding:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #f1f5f9;text-align:center;">
        <div style="font-size:2rem;margin-bottom:.5rem;">📅</div>
        <div style="font-size:.85rem;font-weight:700;color:#111827;margin-bottom:.25rem;">Appointments</div>
        <div style="font-size:.75rem;color:#6b7280;">Book &amp; manage online</div>
      </div>
      <div style="background:white;border-radius:14px;padding:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #f1f5f9;text-align:center;">
        <div style="font-size:2rem;margin-bottom:.5rem;">🚨</div>
        <div style="font-size:.85rem;font-weight:700;color:#111827;margin-bottom:.25rem;">Emergency Care</div>
        <div style="font-size:.75rem;color:#6b7280;">24/7 triage &amp; tracking</div>
      </div>
    </div>
  </div>
</section>

<!-- ══ SERVICES ══ -->
<section class="services" id="services">
  <div class="container">
    <!-- Section divider line -->
    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:2rem;">
      <div style="height:3px;width:48px;background:linear-gradient(90deg,#E74C3C,#f97316);border-radius:2px;flex-shrink:0;"></div>
      <div style="height:1px;flex:1;background:#e5e7eb;"></div>
      <div style="height:3px;width:24px;background:#fecaca;border-radius:2px;flex-shrink:0;"></div>
    </div>
    <div class="text-center">
      <div class="section-tag">Our Services</div>
      <h2 class="section-heading">Comprehensive Care for Every Patient</h2>
      <p class="section-sub">From your first visit to ongoing treatment — explore the full range of services available at HealthCare PMS, Bahir Dar.</p>
    </div>

    <!-- ── Service Navigation Tabs ── -->
    <div class="svc-nav" role="tablist" aria-label="Hospital services">
      <button class="svc-nav-btn active" onclick="showService('outpatient')" role="tab" aria-selected="true">Outpatient</button>
      <button class="svc-nav-btn" onclick="showService('emergency')" role="tab" aria-selected="false">Emergency</button>
      <button class="svc-nav-btn" onclick="showService('lab')" role="tab" aria-selected="false">Laboratory</button>
      <button class="svc-nav-btn" onclick="showService('pharmacy')" role="tab" aria-selected="false">Pharmacy</button>
      <button class="svc-nav-btn" onclick="showService('appointments')" role="tab" aria-selected="false">Appointments</button>
      <button class="svc-nav-btn" onclick="showService('billing')" role="tab" aria-selected="false">Billing</button>
      <button class="svc-nav-btn" onclick="showService('records')" role="tab" aria-selected="false">Medical Records</button>
    </div>

    <!-- ── Outpatient ── -->
    <div class="svc-panel active" id="svc-outpatient" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img">
          <i class="fas fa-stethoscope svc-panel-icon-bg"></i>
          <i class="fas fa-stethoscope svc-panel-icon-fg"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag"><i class="fas fa-stethoscope"></i> Outpatient Care</div>
          <h3>General &amp; Specialist Consultations</h3>
          <p>Our outpatient department provides same-day consultations with qualified doctors across multiple specialties. No overnight stay required — get diagnosed, treated, and on your way.</p>
          <ul class="svc-features">
            <li>General medicine, internal medicine &amp; specialist referrals</li>
            <li>Digital prescriptions sent directly to our pharmacy</li>
            <li>Full visit history accessible via your patient portal</li>
            <li>Follow-up scheduling at the end of every consultation</li>
            <li>Mon – Sat, 2:00 – 14:00 (Ethiopian) / 8:00 AM – 8:00 PM</li>
          </ul>
          <div class="svc-cta-row">
            <a href="#contact" class="svc-btn-ghost"><i class="fas fa-phone"></i> Call Us</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Emergency ── -->
    <div class="svc-panel" id="svc-emergency" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);border-color:#fda4af;">
          <i class="fas fa-truck-medical svc-panel-icon-bg" style="color:#e11d48;"></i>
          <i class="fas fa-truck-medical svc-panel-icon-fg" style="color:#e11d48;filter:drop-shadow(0 8px 24px rgba(225,29,72,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#fff1f2;color:#e11d48;border-color:#fda4af;"><i class="fas fa-truck-medical"></i> Emergency</div>
          <h3>24/7 Emergency &amp; Critical Care</h3>
          <p>Our emergency unit operates around the clock. Patients are triaged immediately on arrival and routed to the appropriate care team. Every second counts — we are always ready.</p>
          <ul class="svc-features">
            <li>Immediate triage and stabilisation on arrival</li>
            <li>Dedicated emergency beds and resuscitation room</li>
            <li>Direct admission to inpatient wards when needed</li>
            <li>Real-time case tracking for family members</li>
            <li>Emergency hotline: +251 91 234 5678 (24/7)</li>
          </ul>
          <div class="svc-cta-row">
            <a href="tel:+251912345678" class="svc-btn-primary" style="background:#e11d48;box-shadow:0 4px 14px rgba(225,29,72,.3);"><i class="fas fa-phone-volume"></i> Call Emergency</a>
            <a href="#contact" class="svc-btn-ghost" style="color:#e11d48;border-color:#fda4af;"><i class="fas fa-map-marker-alt"></i> Find Us</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Laboratory ── -->
    <div class="svc-panel" id="svc-lab" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-color:#86efac;">
          <i class="fas fa-flask svc-panel-icon-bg" style="color:#16a34a;"></i>
          <i class="fas fa-flask svc-panel-icon-fg" style="color:#16a34a;filter:drop-shadow(0 8px 24px rgba(22,163,74,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#f0fdf4;color:#16a34a;border-color:#86efac;"><i class="fas fa-flask"></i> Laboratory</div>
          <h3>Diagnostic &amp; Lab Testing</h3>
          <p>Our in-house laboratory handles a full range of diagnostic tests — from routine blood panels to specialised cultures. Results are delivered digitally to your doctor and your patient portal.</p>
          <ul class="svc-features">
            <li>Blood count, chemistry, lipid panels &amp; more</li>
            <li>Urine, stool, and culture analysis</li>
            <li>Doctor-ordered tests with digital result delivery</li>
            <li>Results viewable in your patient portal</li>
            <li>Rapid turnaround for urgent cases</li>
          </ul>
          <div class="svc-cta-row">
            <button class="svc-btn-primary" style="background:#16a34a;box-shadow:0 4px 14px rgba(22,163,74,.3);" onclick="openModal()"><i class="fas fa-sign-in-alt"></i> View My Results</button>
            <a href="#contact" class="svc-btn-ghost" style="color:#16a34a;border-color:#86efac;"><i class="fas fa-phone"></i> Enquire</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Pharmacy ── -->
    <div class="svc-panel" id="svc-pharmacy" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#93c5fd;">
          <i class="fas fa-pills svc-panel-icon-bg" style="color:#1d4ed8;"></i>
          <i class="fas fa-pills svc-panel-icon-fg" style="color:#1d4ed8;filter:drop-shadow(0 8px 24px rgba(29,78,216,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#eff6ff;color:#1d4ed8;border-color:#93c5fd;"><i class="fas fa-pills"></i> Pharmacy</div>
          <h3>In-House Pharmacy &amp; Dispensing</h3>
          <p>Our on-site pharmacy stocks a wide range of medications. Prescriptions from your doctor are sent electronically — simply collect your medication at the counter with no paperwork needed.</p>
          <ul class="svc-features">
            <li>Electronic prescription fulfilment — no paper needed</li>
            <li>Wide stock of generic and branded medicines</li>
            <li>Pharmacist counselling on dosage and interactions</li>
            <li>Prescription history in your patient portal</li>
            <li>Open Mon – Sat, 2:00 – 14:00 (Ethiopian) / 8:00 AM – 8:00 PM</li>
          </ul>
          <div class="svc-cta-row">
            <button class="svc-btn-primary" style="background:#1d4ed8;box-shadow:0 4px 14px rgba(29,78,216,.3);" onclick="openModal()"><i class="fas fa-sign-in-alt"></i> My Prescriptions</button>
            <a href="#contact" class="svc-btn-ghost" style="color:#1d4ed8;border-color:#93c5fd;"><i class="fas fa-phone"></i> Contact Pharmacy</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Appointments ── -->
    <div class="svc-panel" id="svc-appointments" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#fdf4ff,#fae8ff);border-color:#d8b4fe;">
          <i class="fas fa-calendar-check svc-panel-icon-bg" style="color:#7c3aed;"></i>
          <i class="fas fa-calendar-check svc-panel-icon-fg" style="color:#7c3aed;filter:drop-shadow(0 8px 24px rgba(124,58,237,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#fdf4ff;color:#7c3aed;border-color:#d8b4fe;"><i class="fas fa-calendar-check"></i> Appointments</div>
          <h3>Easy Online Appointment Booking</h3>
          <p>Book, reschedule, or cancel appointments through your patient portal at any time. Choose your preferred doctor and time slot — no phone queues, no waiting at reception.</p>
          <ul class="svc-features">
            <li>Book appointments 24/7 via the patient portal</li>
            <li>Choose doctor, date, and preferred time slot</li>
            <li>Instant confirmation and reminders</li>
            <li>Cancel or reschedule with one click</li>
            <li>Full appointment history always accessible</li>
          </ul>
          <div class="svc-cta-row">
            <button class="svc-btn-primary" style="background:#7c3aed;box-shadow:0 4px 14px rgba(124,58,237,.3);" onclick="openModal()"><i class="fas fa-calendar-plus"></i> Book Appointment</button>
            <a href="#contact" class="svc-btn-ghost" style="color:#7c3aed;border-color:#d8b4fe;"><i class="fas fa-phone"></i> Call Reception</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Billing ── -->
    <div class="svc-panel" id="svc-billing" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;">
          <i class="fas fa-file-invoice-dollar svc-panel-icon-bg" style="color:#b45309;"></i>
          <i class="fas fa-file-invoice-dollar svc-panel-icon-fg" style="color:#b45309;filter:drop-shadow(0 8px 24px rgba(180,83,9,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#fffbeb;color:#b45309;border-color:#fde68a;"><i class="fas fa-file-invoice-dollar"></i> Billing</div>
          <h3>Transparent Billing in Ethiopian Birr</h3>
          <p>All invoices are generated automatically in ETB and available in your patient portal. No hidden fees — every charge is itemised and clearly explained before payment.</p>
          <ul class="svc-features">
            <li>Automated invoices in Ethiopian Birr (ETB)</li>
            <li>Itemised breakdown of every charge</li>
            <li>Full billing history in your patient portal</li>
            <li>Payment confirmation receipts issued instantly</li>
            <li>Billing enquiries handled at the front desk</li>
          </ul>
          <div class="svc-cta-row">
            <button class="svc-btn-primary" style="background:#b45309;box-shadow:0 4px 14px rgba(180,83,9,.3);" onclick="openModal()"><i class="fas fa-sign-in-alt"></i> View My Bills</button>
            <a href="#contact" class="svc-btn-ghost" style="color:#b45309;border-color:#fde68a;"><i class="fas fa-phone"></i> Billing Enquiry</a>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Medical Records ── -->
    <div class="svc-panel" id="svc-records" role="tabpanel">
      <div class="svc-panel-inner">
        <div class="svc-panel-img" style="background:linear-gradient(135deg,#f0fdfa,#ccfbf1);border-color:#5eead4;">
          <i class="fas fa-file-medical svc-panel-icon-bg" style="color:#0f766e;"></i>
          <i class="fas fa-file-medical svc-panel-icon-fg" style="color:#0f766e;filter:drop-shadow(0 8px 24px rgba(15,118,110,.25));"></i>
        </div>
        <div class="svc-panel-content">
          <div class="svc-panel-tag" style="background:#f0fdfa;color:#0f766e;border-color:#5eead4;"><i class="fas fa-file-medical"></i> Medical Records</div>
          <h3>Your Complete Health History, Always Accessible</h3>
          <p>Every visit, diagnosis, prescription, and lab result is stored securely in your digital health record. Access your full medical history anytime through the patient portal — no more lost paper files.</p>
          <ul class="svc-features">
            <li>Complete visit history with doctor notes</li>
            <li>All lab results and diagnostic reports</li>
            <li>Prescription and medication history</li>
            <li>Secure, private access — only you and your care team</li>
            <li>Accessible 24/7 via the patient portal</li>
          </ul>
          <div class="svc-cta-row">
            <button class="svc-btn-primary" style="background:#0f766e;box-shadow:0 4px 14px rgba(15,118,110,.3);" onclick="openModal()"><i class="fas fa-sign-in-alt"></i> Access My Records</button>
            <a href="#contact" class="svc-btn-ghost" style="color:#0f766e;border-color:#5eead4;"><i class="fas fa-phone"></i> Contact Us</a>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- ══ CONTACT & LOCATION ══ -->
<section id="location" style="padding:4rem 1.25rem;background:linear-gradient(135deg,#0c4a6e 0%,#075985 60%,#0369a1 100%);">
  <div class="container">
    <div class="text-center" style="margin-bottom:2rem;">
      <div class="section-tag" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);"><i class="fas fa-map-marker-alt"></i> Contact &amp; Location</div>
      <h2 class="section-heading" style="color:#ffffff;font-family:'Plus Jakarta Sans',sans-serif;">Find Us in Bahir Dar</h2>
      <p class="section-sub" style="color:#bae6fd;">Located near Lake Tana in the heart of Bahir Dar. Our team is ready to assist you every day of the week.</p>
    </div>

    <!-- ── Contact info row above map ── -->
    <div class="loc-info-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;max-width:860px;margin:0 auto 1.75rem;">
      <!-- Address -->
      <div style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:14px;padding:1.1rem 1.25rem;display:flex;align-items:flex-start;gap:.85rem;backdrop-filter:blur(8px);">
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(231,76,60,.25);color:#fca5a5;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0;">
          <i class="fas fa-map-marker-alt"></i>
        </div>
        <div>
          <div style="font-size:.65rem;font-weight:700;color:#bae6fd;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.3rem;">Address</div>
          <div style="font-size:.85rem;color:#f0f9ff;line-height:1.55;">Hospital Road, Kebele 11<br>Bahir Dar, Amhara Region<br>Ethiopia</div>
        </div>
      </div>
      <!-- Phone -->
      <div style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:14px;padding:1.1rem 1.25rem;display:flex;align-items:flex-start;gap:.85rem;backdrop-filter:blur(8px);">
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(231,76,60,.25);color:#fca5a5;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0;">
          <i class="fas fa-phone-volume"></i>
        </div>
        <div>
          <div style="font-size:.65rem;font-weight:700;color:#bae6fd;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.3rem;">Phone</div>
          <a href="tel:+251912345678" style="font-size:.9rem;font-weight:700;color:#fca5a5;display:block;">+251 91 234 5678</a>
          <div style="font-size:.72rem;color:#7dd3fc;margin-top:.1rem;">Emergency · 24/7</div>
          <a href="tel:+251582205678" style="font-size:.82rem;color:#e0f2fe;display:block;margin-top:.3rem;">+251 58 220 5678 <span style="font-size:.7rem;color:#7dd3fc;">(Office)</span></a>
        </div>
      </div>
      <!-- Hours & Email -->
      <div style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:14px;padding:1.1rem 1.25rem;display:flex;align-items:flex-start;gap:.85rem;backdrop-filter:blur(8px);">
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(231,76,60,.25);color:#fca5a5;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0;">
          <i class="fas fa-clock"></i>
        </div>
        <div>
          <div style="font-size:.65rem;font-weight:700;color:#bae6fd;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.3rem;">Hours &amp; Email</div>
          <div style="font-size:.82rem;color:#f0f9ff;line-height:1.6;">Mon – Sat: 8:00 AM – 8:00 PM<br>
          <span style="color:#fca5a5;font-weight:600;"><i class="fas fa-ambulance" style="font-size:.75rem;"></i> Emergency: 24/7</span></div>
          <a href="mailto:info@healthcarepms.et" style="font-size:.78rem;color:#7dd3fc;display:block;margin-top:.3rem;"><i class="fas fa-envelope" style="margin-right:3px;"></i>info@healthcarepms.et</a>
        </div>
      </div>
    </div>

    <!-- Map -->
    <div class="map-wrap" style="position:relative;cursor:pointer;max-width:860px;margin:0 auto;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.12);" onclick="window.open('https://www.google.com/maps/search/Bahir+Dar+Ethiopia/@11.5936,37.3912,15z','_blank')">
      <iframe
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31524.0!2d37.3912!3d11.5936!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1644d653730e66d1%3A0xe54128f60183ed3c!2sBahir%20Dar%2C%20Ethiopia!5e0!3m2!1sen!2set!4v1715000000000!5m2!1sen!2set"
        width="100%" height="380"
        style="display:block;border:none;pointer-events:none;"
        allowfullscreen=""
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        title="HealthCare PMS Hospital — Bahir Dar, Ethiopia">
      </iframe>
      <div style="position:absolute;top:12px;left:12px;background:#E74C3C;color:#fff;padding:.45rem .9rem;border-radius:8px;font-size:.78rem;font-weight:700;display:flex;align-items:center;gap:.5rem;box-shadow:0 3px 10px rgba(231,76,60,.4);">
        <i class="fas fa-hospital-alt"></i> HealthCare PMS — Kebele 11, Bahir Dar
      </div>
      <div style="position:absolute;bottom:12px;left:50%;transform:translateX(-50%);background:rgba(17,24,39,.8);color:#fff;padding:.35rem .85rem;border-radius:20px;font-size:.72rem;font-weight:600;display:flex;align-items:center;gap:.4rem;white-space:nowrap;">
        <i class="fas fa-external-link-alt" style="font-size:.65rem;"></i> Click to open in Google Maps
      </div>
    </div>
  </div>
</section>

<!-- ══ FOOTER ══ -->
<footer>
  <div class="footer-inner">
    <!-- Brand -->
    <div>
      <div class="footer-brand-name">
        <img src="assets/img/logo.svg" alt="HealthCare PMS" style="height:32px;width:auto;filter:brightness(0) invert(1);">
      </div>
      <p class="footer-tagline">Unified patient management for hospitals in Bahir Dar and across Ethiopia.</p>
      <div class="footer-social">
        <a href="#" class="social-btn" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-btn" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
        <a href="#" class="social-btn" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
      </div>
    </div>
    <!-- Quick Links -->
    <div class="footer-col">
      <h4>Quick Links</h4>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="#services">Services</a></li>
        <li><a href="#contact">Contact</a></li>
        <li><a href="help.php">Help</a></li>
      </ul>
    </div>
    <!-- Portal -->
    <div class="footer-col">
      <h4>Portal</h4>
      <ul>
        <li><a href="login.php">Login</a></li>
      </ul>
    </div>
    <!-- Contact -->
    <div class="footer-col">
      <h4>Contact</h4>
      <div class="footer-contact-item"><i class="fas fa-map-marker-alt"></i><span>Hospital Road, Kebele 11<br>Bahir Dar, Ethiopia</span></div>
      <div class="footer-contact-item"><i class="fas fa-phone"></i><span>+251 91 234 5678</span></div>
      <div class="footer-contact-item"><i class="fas fa-envelope"></i><span>info@healthcarepms.et</span></div>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; 2026 HealthCare PMS Ethiopia &mdash; Bahir Dar Branch</span>
    <span><a href="help.php" style="color:var(--red);font-weight:600;">Help</a> &nbsp;&bull;&nbsp; <a href="login.php" style="color:var(--red);font-weight:600;">Login</a></span>
  </div>
</footer>

<!-- ══ LOGIN MODAL ══ -->
<div class="modal-overlay" id="loginModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-brand">
        <div class="modal-brand-icon"><i class="fas fa-heart-pulse"></i></div>
        <div class="modal-brand-text">
          <h3 id="modalTitle">Welcome Back</h3>
          <p>Sign in to HealthCare PMS</p>
        </div>
      </div>
      <button class="modal-close" id="modalClose" aria-label="Close modal"><i class="fas fa-times"></i></button>
    </div>

    <?php if ($adminExists === 0): ?>
    <div class="modal-tabs" id="modalTabs">
      <button class="modal-tab active" data-tab="login"    onclick="switchTab('login')"><i class="fas fa-sign-in-alt"></i> Login</button>
      <button class="modal-tab"        data-tab="register" onclick="switchTab('register')"><i class="fas fa-user-plus"></i> Register as Patient</button>
      <button class="modal-tab"        data-tab="setup"    onclick="switchTab('setup')"><i class="fas fa-user-shield"></i> Admin Setup</button>
    </div>
    <?php else: ?>
    <div class="modal-tabs" id="modalTabs">
      <button class="modal-tab active" data-tab="login"    onclick="switchTab('login')"><i class="fas fa-sign-in-alt"></i> Login</button>
      <button class="modal-tab"        data-tab="register" onclick="switchTab('register')"><i class="fas fa-user-plus"></i> Register as Patient</button>
    </div>
    <?php endif; ?>

    <div class="modal-body">

      <!-- ── Login Panel ── -->
      <div class="modal-panel active" id="panel-login">
        <div class="form-msg" id="loginMsg"></div>
        <form id="loginForm" onsubmit="handleLogin(event)">
          <div class="form-group">
            <label for="loginUser">Username</label>
            <input type="text" id="loginUser" name="username" placeholder="Enter your username"
                   autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
          </div>
          <div class="form-group">
            <label for="loginPass">Password</label>
            <div class="input-wrap">
              <input type="password" id="loginPass" name="password" placeholder="Enter your password"
                     autocomplete="new-password">
              <button type="button" class="pw-toggle" id="pwToggle" aria-label="Toggle password visibility" onclick="togglePw()">
                <i class="fas fa-eye" id="pwIcon"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="btn-submit" id="loginBtn">
            <i class="fas fa-sign-in-alt"></i> <span id="loginBtnText">Sign In</span>
          </button>
        </form>
        <div class="form-footer">
          <a href="forgot-password.php">Forgot password?</a>
        </div>
      </div>

      <?php if ($adminExists === 0): ?>
      <!-- ── Admin Setup Panel ── -->
      <div class="modal-panel" id="panel-setup">
        <div class="admin-setup-notice">
          <h4><i class="fas fa-exclamation-triangle"></i> No Administrator Found</h4>
          <p>No admin account exists yet. Complete the one-time setup to create the first administrator and unlock full system access.</p>
        </div>
        <a href="setup.php" class="btn-setup"><i class="fas fa-user-shield"></i> Go to Admin Setup</a>
      </div>
      <?php endif; ?>

      <!-- ── Register as Patient Panel ── -->
      <div class="modal-panel" id="panel-register">
        <div class="form-msg" id="registerMsg"></div>

        <!-- Success card — shown after registration -->
        <div id="register-success-card" style="display:none;background:linear-gradient(135deg,var(--red),var(--red-dark));color:white;border-radius:12px;padding:1.25rem;margin-bottom:1rem;text-align:center;">
          <div style="font-size:2rem;margin-bottom:.5rem;">&#127881;</div>
          <div style="font-size:.78rem;opacity:.85;text-transform:uppercase;letter-spacing:1px;margin-bottom:.25rem;">Your Patient ID</div>
          <div id="reg-patient-id-display" style="font-size:2rem;font-weight:900;letter-spacing:3px;margin-bottom:.5rem;">#00000</div>
          <div style="font-size:.85rem;opacity:.9;">Username: <strong id="reg-username-display">&mdash;</strong></div>
          <div style="font-size:.78rem;opacity:.75;margin-top:.4rem;">Save this ID &mdash; you will need it to log in next time.</div>
        </div>

        <form id="registerForm" onsubmit="handleRegister(event)">
          <div class="form-group">
            <label for="regName">Full Name *</label>
            <input type="text" id="regName" name="name" placeholder="e.g. Abebe Kebede" required>
          </div>
          <div class="form-group">
            <label for="regEmail">Email Address *</label>
            <input type="email" id="regEmail" name="email" placeholder="e.g. abebe@email.com" required>
          </div>
          <div class="form-group">
            <label for="regUsername">Username *</label>
            <input type="text" id="regUsername" name="username" placeholder="Choose a username" required>
          </div>
          <div class="form-group">
            <label for="regPhone">Phone Number *</label>
            <input type="text" id="regPhone" name="phone" placeholder="e.g. 0912345678 or +251912345678"
                   pattern="^(09[0-9]{8}|07[0-9]{8}|\+2519[0-9]{8}|\+2517[0-9]{8})$"
                   title="Ethiopian phone: 09XXXXXXXX, 07XXXXXXXX, or +251XXXXXXXXX"
                   maxlength="13" required>
          </div>
          <div class="form-group">
            <label for="regGender">Gender *</label>
            <select id="regGender" name="gender" required>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
          </div>
          <div class="form-group">
            <label for="regPass">Password * <small style="color:#9ca3af;">(min 6 chars)</small></label>
            <input type="password" id="regPass" name="password" placeholder="Choose a password" minlength="6" required>
          </div>
          <button type="submit" class="btn-submit" id="registerBtn">
            <i class="fas fa-user-plus"></i> <span id="registerBtnText">Register &amp; Get My ID</span>
          </button>
        </form>
        <div class="form-footer">
          Already have an account?
          <a href="#" onclick="switchTab('login');return false;">Sign in &rarr;</a>
        </div>
      </div>

    </div><!-- /.modal-body -->
  </div><!-- /.modal-box -->
</div><!-- /.modal-overlay -->

<script>
// Clear login fields on every page load — stops browser from restoring previous session values
window.addEventListener('load', function() {
  const u = document.getElementById('loginUser');
  const p = document.getElementById('loginPass');
  if (u) u.value = '';
  if (p) p.value = '';
});

// ── Modal ──
const modal = document.getElementById('loginModal');
function openModal() {
  modal.classList.add('active');
  document.body.style.overflow = 'hidden';
  // Always clear fields when modal opens — prevents browser autofill showing previous credentials
  const userEl = document.getElementById('loginUser');
  const passEl = document.getElementById('loginPass');
  if (userEl) { userEl.value = ''; userEl.type = 'text'; userEl.type = 'text'; }
  if (passEl) { passEl.value = ''; passEl.type = 'password'; }
  // Reset eye icon
  const ico = document.getElementById('pwIcon');
  if (ico) ico.className = 'fas fa-eye';
  // Clear any previous error message
  clearMsg();
  setTimeout(() => { if (userEl) userEl.focus(); }, 100);
}
function closeModal() {
  modal.classList.remove('active');
  document.body.style.overflow = '';
  clearMsg();
}
document.getElementById('modalClose').addEventListener('click', closeModal);
modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && modal.classList.contains('active')) closeModal(); });

// ── Tabs ──
function switchTab(tab) {
  document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.modal-panel').forEach(p => p.classList.remove('active'));
  document.querySelector('[data-tab="' + tab + '"]').classList.add('active');
  document.getElementById('panel-' + tab).classList.add('active');
}

// ── Service Navigation ──
function showService(id) {
  // hide all panels
  document.querySelectorAll('.svc-panel').forEach(p => p.classList.remove('active'));
  // deactivate all nav buttons
  document.querySelectorAll('.svc-nav-btn').forEach(b => {
    b.classList.remove('active');
    b.setAttribute('aria-selected', 'false');
  });
  // activate selected panel
  const panel = document.getElementById('svc-' + id);
  if (panel) panel.classList.add('active');
  // activate matching button
  const btns = document.querySelectorAll('.svc-nav-btn');
  btns.forEach(b => {
    if (b.getAttribute('onclick') === "showService('" + id + "')") {
      b.classList.add('active');
      b.setAttribute('aria-selected', 'true');
    }
  });
}

// ── Password Toggle ──
function togglePw() {
  const inp = document.getElementById('loginPass');
  const ico = document.getElementById('pwIcon');
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.className = 'fas fa-eye-slash';
  } else {
    inp.type = 'password';
    ico.className = 'fas fa-eye';
  }
}

// ── Message helpers ──
function showMsg(msg, type) {
  const el = document.getElementById('loginMsg');
  el.textContent = msg;
  el.className = 'form-msg ' + type;
}
function clearMsg() {
  const el = document.getElementById('loginMsg');
  el.textContent = '';
  el.className = 'form-msg';
}

// ── Login: try staff API first, then patient API ──
async function handleLogin(e) {
  e.preventDefault();
  clearMsg();
  const btn      = document.getElementById('loginBtn');
  const btnText  = document.getElementById('loginBtnText');
  const username = document.getElementById('loginUser').value.trim();
  const password = document.getElementById('loginPass').value;

  // Custom validation messages
  if (!username && !password) {
    showMsg('Please enter your username and password.', 'error');
    document.getElementById('loginUser').focus();
    return;
  }
  if (!username) {
    showMsg('Please enter your username.', 'error');
    document.getElementById('loginUser').focus();
    return;
  }
  if (!password) {
    showMsg('Please enter your password.', 'error');
    document.getElementById('loginPass').focus();
    return;
  }

  btn.disabled = true;
  btnText.textContent = 'Signing in...';

  const fd = new FormData();
  fd.append('username', username);
  fd.append('password', password);

  try {
    // Try staff login first
    const staffRes  = await fetch('api/auth/login.php', { method: 'POST', body: fd });
    const staffData = await staffRes.json();

    if (staffData.status === 'success') {
      showMsg('Welcome, ' + staffData.username + '! Redirecting...', 'success');
      setTimeout(() => { window.location.href = staffData.redirect || 'dashboard.php'; }, 800);
      return;
    }

    // Then try patient login
    const patRes  = await fetch('api/auth/patient_login.php', { method: 'POST', body: fd });
    const patData = await patRes.json();

    if (patData.status === 'success') {
      showMsg('Welcome, ' + patData.name + '! Redirecting...', 'success');
      setTimeout(() => { window.location.href = 'patient_portal.php'; }, 800);
      return;
    }

    showMsg('Incorrect username or password. Please try again.', 'error');
  } catch (err) {
    showMsg('Connection error. Please try again.', 'error');
  } finally {
    btn.disabled = false;
    btnText.textContent = 'Sign In';
  }
}

// ── Register as Patient ──
async function handleRegister(e) {
  e.preventDefault();
  const msgEl   = document.getElementById('registerMsg');
  const btn     = document.getElementById('registerBtn');
  const btnText = document.getElementById('registerBtnText');

  msgEl.textContent = '';
  msgEl.className   = 'form-msg';
  btn.disabled      = true;
  btnText.textContent = 'Registering...';

  try {
    const res  = await fetch('api/auth/patient_self_register.php', { method: 'POST', body: new FormData(e.target) });
    const data = await res.json();

    if (data.status === 'success') {
      // Show the ID card
      document.getElementById('reg-patient-id-display').textContent =
        '#' + String(data.patient_id).padStart(5, '0');
      document.getElementById('reg-username-display').textContent = data.username;
      document.getElementById('register-success-card').style.display = 'block';

      msgEl.textContent = '\u2713 ' + data.message + ' Username: ' + data.username;
      msgEl.className   = 'form-msg success';
      e.target.style.display = 'none'; // hide form, show ID card
    } else {
      msgEl.textContent = data.message || 'Registration failed.';
      msgEl.className   = 'form-msg error';
    }
  } catch (err) {
    msgEl.textContent = 'Connection error. Please try again.';
    msgEl.className   = 'form-msg error';
  } finally {
    btn.disabled    = false;
    btnText.textContent = 'Register & Get My ID';
  }
}

// ── Mobile Nav ──
const mobileNav = document.getElementById('mobileNav');
document.getElementById('hamburgerBtn').addEventListener('click', function() {
  mobileNav.classList.add('open');
  document.body.style.overflow = 'hidden';
});
function closeMobileNav() {
  mobileNav.classList.remove('open');
  document.body.style.overflow = '';
}
document.getElementById('mobOverlay').addEventListener('click', closeMobileNav);
document.getElementById('mobClose').addEventListener('click', closeMobileNav);
document.querySelectorAll('.mob-link').forEach(function(link) {
  link.addEventListener('click', closeMobileNav);
});

// ── Contact Form ──
function sendContactMessage() {
  const name    = document.getElementById('contact-name').value.trim();
  const contact = document.getElementById('contact-contact').value.trim();
  const message = document.getElementById('contact-message').value.trim();
  const msgBox  = document.getElementById('contact-msg');

  if (!name || !contact || !message) {
    msgBox.style.cssText = 'display:block;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;padding:.75rem 1rem;';
    msgBox.textContent = '⚠ Please fill in all fields before sending.';
    return;
  }
  msgBox.style.cssText = 'display:block;background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;border-radius:8px;padding:.75rem 1rem;';
  msgBox.textContent = '✓ Message sent! We will get back to you shortly.';
  document.getElementById('contact-name').value = '';
  document.getElementById('contact-contact').value = '';
  document.getElementById('contact-message').value = '';
  setTimeout(() => { msgBox.style.display = 'none'; }, 4000);
}

// ── Scroll Spy — highlight active nav link ──
(function() {
  const sections = [
    { id: 'about',     nav: 'nav-about'    },
    { id: 'services',  nav: 'nav-services' },
    { id: 'contact',   nav: 'nav-contact'  },
  ];
  function onScroll() {
    const scrollY = window.scrollY + 100;
    let active = null;
    sections.forEach(function(s) {
      const el = document.getElementById(s.id);
      if (el && el.offsetTop <= scrollY) active = s.nav;
    });
    document.querySelectorAll('.nav-links a').forEach(function(a) { a.classList.remove('active'); });
    if (active) {
      const el = document.getElementById(active);
      if (el) el.classList.add('active');
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
})();
</script>
</body>
</html>


