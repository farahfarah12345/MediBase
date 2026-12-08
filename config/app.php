<?php
// config/app.php

define('APP_NAME',    'MediBase University Health');
define('APP_VERSION', '2.0.0');

// ── Auto-detect BASE_URL from the folder name ─────────────────
// Works regardless of what you renamed the folder to in htdocs/
if (!defined('BASE_URL')) {
    // Get the subfolder path up to /public/
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Remove everything from /public/ onward
    $base = preg_replace('#/public(/.*)?$#', '', $script);
    // Remove trailing slash
    define('BASE_URL', rtrim($base, '/'));
}

define('SESSION_NAME',     'mb_uni_sess');
define('SESSION_LIFETIME', 7200);   // 2 hours

define('ROLES', ['admin','doctor','nurse','patient']);
define('PWD_MIN_LEN', 8);
define('TEMP_PWD_LEN', 10);

// ── v2 additions ──────────────────────────────────────────────
define('PATIENT_ROLES', ['student','professor','staff','employee']);
define('REPORT_TYPES', [
    'Diagnosis','Prescription','Symptoms','Doctor Notes','Nurse Notes',
    'Lab Test Results','X-Ray Report','MRI/CT Scan','Blood Test',
    'Vaccination Record','Allergy Record','Follow-up Notes',
    'Emergency Report','Surgery History','Other',
]);
// Uploaded report files live OUTSIDE public/ and are served only through
// public/shared/download-report-file.php after a permission check.
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/medical/');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);
define('UPLOAD_ALLOWED_EXT', ['pdf','jpg','jpeg','png']);
define('CLINIC_NAME',    'MediBase University Medical Clinic');
define('CLINIC_CONTACT', 'University Campus | Tel: +880 2 XXXX-XXXX | clinic@medibase.edu');

// ── v2.1 additions (paper features) ───────────────────────────
define('APP_TIMEZONE', 'Asia/Dhaka');   // XAMPP defaults to a European zone; attendance times need the clinic's zone
date_default_timezone_set(APP_TIMEZONE);
define('ALLOCATION_ITEM_CATEGORY',  'Hygiene');   // inventory category issued through Allocation
define('ALLOCATION_MONTHLY_LIMIT',  3);           // max units per patient per calendar month (usage limit)
define('ATTENDANCE_LATE_AFTER',     '09:30:00');  // first login after this time is marked Late
define('ADMISSION_LEVELS',  ['Low','Medium','High','Critical']);
define('ADMISSION_CONDITIONS', ['Critical','Serious','Stable','Improving','Recovered']);
