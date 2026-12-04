================================================================
  CareStream PMS — Patient Management System
  Final Year Project | Bahir Dar University | Ethiopia
================================================================
  Stack   : PHP 8.0 | MySQL | HTML/CSS/JS | XAMPP
  Currency: Ethiopian Birr (ETB)
================================================================

  SETUP (5 minutes)
  -----------------
  1. Copy 'pms' folder → C:\xampp\htdocs\pms\
  2. Start XAMPP → Apache + MySQL
  3. phpMyAdmin → New DB: pms (utf8_general_ci)
     → Import: C:\xampp\htdocs\pms\database.sql
  4. Open http://localhost/pms/

================================================================
  LOGIN CREDENTIALS
================================================================

  STAFF (login at http://localhost/pms/)
  Role            Username     Password        Page
  --------------- ------------ --------------- ----------------
  Administrator   admin        Admin2026$      admin.php
  Doctor          doctor       Doctor2026$     dashboard.php
  Receptionist    reception    Recept2026$     dashboard.php
  Pharmacist      pharmacist   Pharma2026$     pharmacy.html
  Lab Technician  labtech      Labtech2026$    lab_portal.php

  PATIENTS (same login page — click "Patient" tab)
  Name            Username     Password
  --------------- ------------ ---------------
  Abeba Kebede    abeba1       Patient2026$
  Biruk Alemu     biruk2       Patient2026$
  Chaltu Mamo     chaltu3      Patient2026$

================================================================
  ROLE DETAILS
================================================================

  ADMINISTRATOR (admin.php)
  -------------------------
  - Create / deactivate / remove staff accounts
  - View live hospital overview: patients, bills, emergencies,
    rooms, lab tests, prescriptions, appointments today
  - Read and reply to patient complaints
  - View full audit log (every action, who, when, IP address)
  CANNOT: add patients, write records, create bills, dispense

  DOCTOR (dashboard.php)
  ----------------------
  - View all patients (read-only)
  - Book appointments (auto-assigned to themselves)
  - Mark appointments as Completed
  - Cancel / reschedule only appointments assigned to them
    (locked within 6 hours of appointment time)
  - Write medical records: diagnosis, treatment plan, notes
  - Write prescriptions with medicines, dosage, frequency,
    duration, quantity (multiple medicines per prescription)
  - Request lab tests; view results from lab technician
  - "Write Rx" shortcut from completed lab result
  - View emergency feed (read-only)
  CANNOT: add patients, create bills, dispense medicines

  RECEPTIONIST (dashboard.php + billing.html)
  -------------------------------------------
  - Register new patients (generates portal login slip)
  - Edit patient details
  - Book appointments on behalf of patients (selects doctor)
  - Confirm patient-requested appointments (assign doctor,
    adjust date/time if needed)
  - Cancel / reschedule only appointments they booked
  - Register emergency cases:
      * Existing patient — select from list
      * Walk-in — enter name/gender/phone (auto-creates record)
      * Set triage: Red=Immediate / Yellow=Urgent / Green=Minor
      * Assign to emergency room
  - Discharge emergency patient (only after bill is paid)
  - Create invoices for all services (ETB amounts)
  - Mark invoices as PAID → unlocks pharmacy and lab
  - Update room occupancy and status
  - View reports + export patient list as CSV
  CANNOT: write medical records, prescriptions, dispense

  PHARMACIST (pharmacy.html)
  --------------------------
  - View pending prescriptions with payment status
  - Dispense prescription ONLY after bill is marked paid
    (stock auto-deducted, dispensed timestamp recorded)
  - Add new medicines to inventory (name, category, qty, price)
  - Restock existing medicines (add qty or set exact qty)
  - View dispensed history
  - See low-stock warnings (< 10 units)
  CANNOT: dispense before bill paid, create bills, edit records

  LAB TECHNICIAN (lab_portal.php)
  --------------------------------
  - View all doctor-requested lab tests
  - Start a test → status = In Progress (bill must be paid)
  - Write Result → upload findings → status = Completed
  - Filter tests by: Requested / In Progress / Completed
  CANNOT: start test before bill paid, request tests, dispense

  PATIENT (patient_portal.php)
  ----------------------------
  - View Patient ID card and personal details
  - Update own phone number and address
  - Request appointments (receptionist confirms with doctor)
  - Cancel / reschedule own appointments (6-hour lock applies)
  - View own invoices with ETB amounts and payment status
  - View own prescriptions and dispensing status
  - View own lab test results
  - Submit complaints to admin; track replies and status
  - Change own username, email, or password
  CANNOT: view other patients' data, pay online, access staff

================================================================
  FULL WORKFLOW TEST
================================================================

  KEY RULE: Pharmacy and Lab are BLOCKED until bill is PAID.
            This is enforced server-side (not just UI).

  Step 1  RECEPTIONIST  → Add Patient → Book Appointment
  Step 2  DOCTOR        → Complete Appointment
                        → Write Medical Record (diagnosis)
                        → Write Prescription (medicines)
                        → Request Lab Test
  Step 3  RECEPTIONIST  → billing.html
                        → Create Invoice → Mark as Paid
  Step 4  PHARMACIST    → Dispense prescription
                          (stock auto-deducted)
  Step 5  LAB TECH      → Start test → Write Result → Submit
  Step 6  DOCTOR        → View lab result
                        → Write follow-up prescription
  Step 7  PATIENT       → View appointments, billing,
                          prescriptions → Submit complaint
  Step 8  ADMIN         → Reply to complaint → View audit log

  EMERGENCY FLOW:
  RECEPTIONIST → Register emergency (walk-in or existing)
               → Assign triage level + room
  DOCTOR       → Views live emergency feed
  RECEPTIONIST → Create emergency bill → Mark Paid
               → Discharge patient

================================================================
  DEMO DATA INCLUDED
================================================================

  - 5 staff accounts (all roles covered)
  - 3 patients with portal accounts
  - 8 medicines in pharmacy inventory
  - 7 hospital rooms (General Ward, ICU, Maternity,
    Surgery, Private, Emergency)

================================================================
  IMPORTANT NOTES
================================================================

  Password Reset : System generates a reset link shown in the
                   browser (no email server in local setup).
                   Patients without email can reset using
                   Patient ID + registered phone number.

  Database Backup: Double-click backup_db.bat to save a
                   dated .sql backup to the backups/ folder.

================================================================
  System: CareStream PMS | XAMPP 8.0.30 | Windows 10/11
  PHP: 8.0.30 | MySQL: MariaDB 10.4.32
================================================================
