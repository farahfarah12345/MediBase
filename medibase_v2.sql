-- ============================================================
-- MediBase University Medical Clinic Management System v2.0
-- UPGRADED: Student → Patient | Full CRUD | Medical Reports
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- DATABASE
-- ============================================================
CREATE DATABASE IF NOT EXISTS `medibase_uni_v2`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE `medibase_uni_v2`;

-- ============================================================
-- 1. USER (central auth table)
--    NOTE: user_type 'student' changed to 'patient'
-- ============================================================
CREATE TABLE `user` (
  `user_id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`        VARCHAR(150) NOT NULL DEFAULT '',
  `gender`           ENUM('Male','Female','Other') DEFAULT NULL,
  `date_of_birth`    DATE DEFAULT NULL,
  `email`            VARCHAR(254) NOT NULL,
  `address`          TEXT DEFAULT NULL,
  `phone`            VARCHAR(20) DEFAULT NULL,
  `department`       VARCHAR(100) DEFAULT NULL,
  `password_hash`    VARCHAR(255) NOT NULL,
  `user_type`        ENUM('admin','doctor','nurse','patient') NOT NULL DEFAULT 'patient',
  `must_change_pwd`  TINYINT(1) NOT NULL DEFAULT 1,
  `is_first_login`   TINYINT(1) NOT NULL DEFAULT 0,
  `profile_complete` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_type` (`user_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. DOCTORS
-- ============================================================
CREATE TABLE `doctors` (
  `doctor_id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`             INT UNSIGNED NOT NULL,
  `employee_id`         VARCHAR(50) NOT NULL,
  `full_name`           VARCHAR(150) DEFAULT NULL,
  `specialization`      VARCHAR(150) DEFAULT NULL,
  `department`          VARCHAR(100) DEFAULT NULL,
  `consultation_fee`    DECIMAL(10,2) DEFAULT NULL,
  `contact_number`      VARCHAR(20) DEFAULT NULL,
  `gender`              ENUM('Male','Female','Other') DEFAULT NULL,
  `availability_status` ENUM('Available','Unavailable','On Leave') NOT NULL DEFAULT 'Available',
  `bio`                 TEXT DEFAULT NULL,
  `address`             TEXT DEFAULT NULL,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`doctor_id`),
  UNIQUE KEY `uq_doctors_user`     (`user_id`),
  UNIQUE KEY `uq_doctors_employee` (`employee_id`),
  CONSTRAINT `fk_doctors_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. NURSES
-- ============================================================
CREATE TABLE `nurses` (
  `nurse_id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED NOT NULL,
  `employee_id`    VARCHAR(50) NOT NULL,
  `full_name`      VARCHAR(150) DEFAULT NULL,
  `department`     VARCHAR(100) DEFAULT NULL,
  `contact_number` VARCHAR(20) DEFAULT NULL,
  `gender`         ENUM('Male','Female','Other') DEFAULT NULL,
  `address`        TEXT DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`nurse_id`),
  UNIQUE KEY `uq_nurses_user`     (`user_id`),
  UNIQUE KEY `uq_nurses_employee` (`employee_id`),
  CONSTRAINT `fk_nurses_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. PATIENTS (formerly students)
--    Added: role, illness fields
-- ============================================================
CREATE TABLE `patients` (
  `patient_id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`                 INT UNSIGNED NOT NULL,
  `patient_uid`             VARCHAR(30) DEFAULT NULL COMMENT 'University-issued unique ID',
  `full_name`               VARCHAR(150) NOT NULL DEFAULT '',
  `email`                   VARCHAR(254) NOT NULL,
  `role`                    ENUM('student','professor','staff','employee') NOT NULL DEFAULT 'student',
  `course`                  VARCHAR(150) DEFAULT NULL,
  `year_level`              VARCHAR(20) DEFAULT NULL,
  `contact_number`          VARCHAR(20) DEFAULT NULL,
  `blood_group`             VARCHAR(5) DEFAULT NULL,
  `illness`                 VARCHAR(250) DEFAULT NULL COMMENT 'Primary/known illness',
  `emergency_contact_name`  VARCHAR(150) DEFAULT NULL,
  `emergency_contact_phone` VARCHAR(20) DEFAULT NULL,
  `medical_history`         TEXT DEFAULT NULL,
  `created_at`              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`patient_id`),
  UNIQUE KEY `uq_patients_user`  (`user_id`),
  UNIQUE KEY `uq_patients_email` (`email`),
  UNIQUE KEY `uq_patients_uid`   (`patient_uid`),
  KEY `idx_patients_name` (`full_name`),
  CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. ALLERGIES
-- ============================================================
CREATE TABLE `allergy` (
  `allergy_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  PRIMARY KEY (`allergy_id`),
  UNIQUE KEY `uq_allergy_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `allergy` (`name`) VALUES
('Penicillin'),('Aspirin'),('Ibuprofen'),('Sulfa drugs'),('Latex'),
('Peanuts'),('Tree nuts'),('Shellfish'),('Eggs'),('Milk'),
('Soy'),('Wheat/Gluten'),('Bee stings'),('Dust mites'),('Cat dander'),('Dog dander');

CREATE TABLE `patient_allergy_info` (
  `patient_id` INT UNSIGNED NOT NULL,
  `allergy_id` INT UNSIGNED NOT NULL,
  `level`      ENUM('Mild','Moderate','Severe','Life-threatening') NOT NULL DEFAULT 'Mild',
  PRIMARY KEY (`patient_id`,`allergy_id`),
  CONSTRAINT `fk_pai_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pai_allergy` FOREIGN KEY (`allergy_id`) REFERENCES `allergy`   (`allergy_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. DOCTOR AVAILABILITY
-- ============================================================
CREATE TABLE `availability` (
  `availability_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id`       INT UNSIGNED NOT NULL,
  `day_of_week`     ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time`      TIME NOT NULL,
  `end_time`        TIME NOT NULL,
  `slot_duration`   INT NOT NULL DEFAULT 10,
  `is_active`       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`availability_id`),
  CONSTRAINT `fk_avail_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. APPOINTMENTS (student_id → patient_id)
-- ============================================================
CREATE TABLE `appointments` (
  `appointment_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`       INT UNSIGNED NOT NULL,
  `doctor_id`        INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `reason`           TEXT DEFAULT NULL,
  `priority`         ENUM('Normal','Urgent','Emergency') NOT NULL DEFAULT 'Normal',
  `status`           ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `notes`            TEXT DEFAULT NULL,
  `queue_number`     INT DEFAULT NULL,
  `is_followup`      TINYINT(1) NOT NULL DEFAULT 0,
  `followup_ref_id`  INT UNSIGNED DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`),
  KEY `idx_appts_patient` (`patient_id`),
  KEY `idx_appts_doctor`  (`doctor_id`),
  KEY `idx_appts_date`    (`appointment_date`),
  KEY `idx_appts_status`  (`status`),
  CONSTRAINT `fk_appts_doctor`  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`  (`doctor_id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appts_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. CONSULTATIONS
-- ============================================================
CREATE TABLE `consultations` (
  `consultation_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id`     INT UNSIGNED NOT NULL,
  `doctor_id`          INT UNSIGNED NOT NULL,
  `patient_id`         INT UNSIGNED NOT NULL,
  `consultation_date`  DATE NOT NULL,
  `diagnosis`          TEXT DEFAULT NULL,
  `consultation_notes` TEXT DEFAULT NULL,
  `follow_up_date`     DATE DEFAULT NULL,
  `follow_up_notes`    TEXT DEFAULT NULL,
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`consultation_id`),
  CONSTRAINT `fk_consult_doctor`  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`  (`doctor_id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_consult_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. MEDICAL REPORTS (NEW MODULE)
-- ============================================================
CREATE TABLE `medical_reports` (
  `report_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`   INT UNSIGNED NOT NULL,
  `report_type`  ENUM(
    'Diagnosis','Prescription','Symptoms','Doctor Notes','Nurse Notes',
    'Lab Test Results','X-Ray Report','MRI/CT Scan','Blood Test',
    'Vaccination Record','Allergy Record','Follow-up Notes',
    'Emergency Report','Surgery History','Other'
  ) NOT NULL DEFAULT 'Diagnosis',
  `title`        VARCHAR(250) NOT NULL,
  `description`  TEXT DEFAULT NULL,
  `symptoms`     TEXT DEFAULT NULL,
  `doctor_notes` TEXT DEFAULT NULL,
  `nurse_notes`  TEXT DEFAULT NULL,
  `file_upload`  VARCHAR(500) DEFAULT NULL COMMENT 'Stored file path',
  `file_type`    VARCHAR(50) DEFAULT NULL COMMENT 'pdf, image, etc.',
  `added_by`     INT UNSIGNED DEFAULT NULL COMMENT 'user_id of doctor or nurse (NULL if that account was deleted)',
  `added_role`   ENUM('doctor','nurse','admin') NOT NULL DEFAULT 'doctor',
  `visit_date`   DATE NOT NULL,
  `is_private`   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Private=admin+doctor only',
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_id`),
  KEY `idx_mr_patient`    (`patient_id`),
  KEY `idx_mr_added_by`   (`added_by`),
  KEY `idx_mr_visit_date` (`visit_date`),
  CONSTRAINT `fk_mr_patient`  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mr_added_by` FOREIGN KEY (`added_by`)   REFERENCES `user`     (`user_id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. MEDICINES & INVENTORY
-- ============================================================
CREATE TABLE `medicines` (
  `medicine_id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_name`       VARCHAR(200) NOT NULL,
  `generic_name`        VARCHAR(200) DEFAULT NULL,
  `category`            VARCHAR(100) DEFAULT NULL,
  `quantity`            INT NOT NULL DEFAULT 0,
  `unit`                VARCHAR(30) DEFAULT 'tablet',
  `expiry_date`         DATE DEFAULT NULL,
  `low_stock_threshold` INT NOT NULL DEFAULT 10,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`medicine_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `medicines` (`medicine_name`,`generic_name`,`category`,`quantity`,`unit`,`expiry_date`,`low_stock_threshold`) VALUES
('Paracetamol 500mg','Acetaminophen','Analgesic',200,'tablet','2027-06-01',20),
('Amoxicillin 250mg','Amoxicillin','Antibiotic',150,'capsule','2027-03-01',15),
('Metformin 500mg','Metformin HCl','Antidiabetic',100,'tablet','2027-08-01',10),
('Amlodipine 5mg','Amlodipine besylate','Antihypertensive',80,'tablet','2027-07-01',10),
('Atorvastatin 10mg','Atorvastatin calcium','Statin',90,'tablet','2027-09-01',10),
('Omeprazole 20mg','Omeprazole','PPI',120,'capsule','2027-05-01',15),
('Salbutamol Inhaler','Albuterol','Bronchodilator',30,'inhaler','2027-04-01',5),
('Cetirizine 10mg','Cetirizine HCl','Antihistamine',160,'tablet','2027-10-01',20),
('Metronidazole 400mg','Metronidazole','Antibiotic',100,'tablet','2027-11-01',10),
('Azithromycin 500mg','Azithromycin','Antibiotic',60,'tablet','2027-02-01',8);

-- ============================================================
-- 11. PRESCRIPTIONS
-- ============================================================
CREATE TABLE `prescriptions` (
  `prescription_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `consultation_id` INT UNSIGNED NOT NULL,
  `medicine_id`     INT UNSIGNED NOT NULL,
  `dosage_amount`   DECIMAL(8,2) DEFAULT NULL,
  `dosage_unit`     VARCHAR(30) DEFAULT NULL,
  `frequency`       VARCHAR(80) DEFAULT NULL,
  `duration`        VARCHAR(80) DEFAULT NULL,
  `instruction`     TEXT DEFAULT NULL,
  `dispensed`       TINYINT(1) NOT NULL DEFAULT 0,
  `dispensed_at`    DATETIME DEFAULT NULL,
  PRIMARY KEY (`prescription_id`),
  CONSTRAINT `fk_rx_consult`  FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`consultation_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rx_medicine` FOREIGN KEY (`medicine_id`)     REFERENCES `medicines`     (`medicine_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. LAB TESTS
-- ============================================================
CREATE TABLE `lab_tests` (
  `lab_test_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `consultation_id` INT UNSIGNED NOT NULL,
  `patient_id`      INT UNSIGNED NOT NULL,
  `doctor_id`       INT UNSIGNED NOT NULL,
  `test_name`       VARCHAR(200) NOT NULL,
  `request_date`    DATE NOT NULL,
  `status`          ENUM('Requested','In Progress','Done','Completed','Cancelled') NOT NULL DEFAULT 'Requested',
  `result`          TEXT DEFAULT NULL,
  `result_date`     DATE DEFAULT NULL,
  `notes`           TEXT DEFAULT NULL,
  `patient_done_at` DATETIME DEFAULT NULL COMMENT 'When patient clicked done',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lab_test_id`),
  CONSTRAINT `fk_lab_consult`  FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`consultation_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_patient`  FOREIGN KEY (`patient_id`)      REFERENCES `patients`      (`patient_id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_lab_doctor`   FOREIGN KEY (`doctor_id`)       REFERENCES `doctors`       (`doctor_id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. FOLLOW-UPS
-- ============================================================
CREATE TABLE `follow_ups` (
  `followup_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `consultation_id` INT UNSIGNED NOT NULL,
  `patient_id`      INT UNSIGNED NOT NULL,
  `doctor_id`       INT UNSIGNED NOT NULL,
  `followup_date`   DATE NOT NULL,
  `notes`           TEXT DEFAULT NULL,
  `status`          ENUM('Scheduled','Booked','Completed','Missed') NOT NULL DEFAULT 'Scheduled',
  `appointment_id`  INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`followup_id`),
  CONSTRAINT `fk_fu_consult`  FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`consultation_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fu_patient`  FOREIGN KEY (`patient_id`)      REFERENCES `patients`      (`patient_id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_fu_doctor`   FOREIGN KEY (`doctor_id`)       REFERENCES `doctors`       (`doctor_id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. NOTIFICATIONS
-- ============================================================
CREATE TABLE `notifications` (
  `notification_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `type`            ENUM('appointment','lab_test','medicine','followup','reminder','system') NOT NULL DEFAULT 'system',
  `title`           VARCHAR(200) NOT NULL,
  `message`         TEXT NOT NULL,
  `is_read`         TINYINT(1) NOT NULL DEFAULT 0,
  `related_id`      INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. FEEDBACK
-- ============================================================
CREATE TABLE `feedback` (
  `feedback_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`  INT UNSIGNED NOT NULL,
  `type`        ENUM('Feedback','Complaint','Suggestion') NOT NULL DEFAULT 'Feedback',
  `subject`     VARCHAR(250) NOT NULL,
  `message`     TEXT NOT NULL,
  `status`      ENUM('Open','Under Review','Resolved','Closed') NOT NULL DEFAULT 'Open',
  `admin_notes` TEXT DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`feedback_id`),
  CONSTRAINT `fk_fb_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. AUDIT LOG
-- ============================================================
CREATE TABLE `audit_log` (
  `log_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(60) DEFAULT NULL,
  `record_id`  INT UNSIGNED DEFAULT NULL,
  `old_value`  TEXT DEFAULT NULL,
  `new_value`  TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- Default password for ALL accounts: Admin@1234
-- ============================================================
INSERT INTO `user` (`full_name`,`email`,`password_hash`,`user_type`,`must_change_pwd`,`is_first_login`,`profile_complete`,`gender`,`department`) VALUES
('System Administrator','admin@medibase.bd','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','admin',0,0,1,'Male','Administration'),
('Dr. Ayesha Rahman','dr.ayesha@medibase.bd','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','doctor',0,0,1,'Female','Cardiology'),
('Dr. Tanvir Islam','dr.tanvir@medibase.bd','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','doctor',0,0,1,'Male','Neurology'),
('Dr. Mita Sultana','dr.mita@medibase.bd','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','doctor',0,0,1,'Female','Endocrinology'),
('Nurse Salma Begum','nurse.salma@medibase.bd','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','nurse',0,0,1,'Female','ICU'),
('Farida Hossain','farida@patient.uni','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','patient',0,0,1,'Female','CSE'),
('Sabbir Ahmed','sabbir@patient.uni','$2y$12$xeQ5BAPLB6NfaxCVpZL1KOrzqIqfS/O/YJUSUot9HkxnOMpi5YGQK','patient',0,0,1,'Male','EEE');

INSERT INTO `doctors` (`user_id`,`employee_id`,`full_name`,`specialization`,`department`,`consultation_fee`,`gender`,`bio`) VALUES
(2,'DOC-001','Dr. Ayesha Rahman','Cardiology','Cardiology',500.00,'Female','Senior cardiologist with 15 years of experience.'),
(3,'DOC-002','Dr. Tanvir Islam','Neurology','Neurology',600.00,'Male','Specialist in neurological disorders.'),
(4,'DOC-003','Dr. Mita Sultana','Endocrinology','Endocrinology',550.00,'Female','Expert in diabetes and hormonal conditions.');

INSERT INTO `nurses` (`user_id`,`employee_id`,`full_name`,`department`,`gender`) VALUES
(5,'NUR-001','Nurse Salma Begum','ICU','Female');

INSERT INTO `patients` (`user_id`,`patient_uid`,`full_name`,`email`,`role`,`course`,`year_level`,`contact_number`,`blood_group`,`illness`) VALUES
(6,'PAT-2024-001','Farida Hossain','farida@patient.uni','student','BSc Computer Science','Year 2','+8801766666666','B+','Seasonal Allergy'),
(7,'PAT-2024-002','Sabbir Ahmed','sabbir@patient.uni','student','BSc Electrical Eng.','Year 3','+8801799999999','O+','Hypertension');

-- ============================================================
-- v2.1 additions — features described in the MediBase paper
--   Admission (+ recovery tracking), Staff Attendance,
--   Allocation (hygiene-pad distribution with usage limits)
-- Safe to run more than once.
-- ============================================================

-- ── ADMISSIONS (paper ER: ADMISSION) ─────────────────────────
CREATE TABLE IF NOT EXISTS `admissions` (
  `admission_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`       INT UNSIGNED NOT NULL,
  `consultation_id`  INT UNSIGNED DEFAULT NULL,
  `admitted_by`      INT UNSIGNED DEFAULT NULL COMMENT 'user_id of doctor/nurse (NULL if account deleted)',
  `admission_date`   DATETIME NOT NULL,
  `discharge_date`   DATETIME DEFAULT NULL,
  `admission_reason` TEXT NOT NULL,
  `admission_type`   ENUM('Regular','Emergency') NOT NULL DEFAULT 'Regular',
  `emergency_level`  ENUM('Low','Medium','High','Critical') DEFAULT NULL,
  `room_number`      VARCHAR(20) DEFAULT NULL,
  `status`           ENUM('Admitted','Discharged') NOT NULL DEFAULT 'Admitted',
  `discharge_notes`  TEXT DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`admission_id`),
  KEY `idx_adm_patient` (`patient_id`),
  KEY `idx_adm_status`  (`status`),
  CONSTRAINT `fk_adm_patient`      FOREIGN KEY (`patient_id`)      REFERENCES `patients`      (`patient_id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_adm_consultation` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`consultation_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_adm_by`           FOREIGN KEY (`admitted_by`)     REFERENCES `user`          (`user_id`)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- recovery tracking: progress notes while the patient is admitted
CREATE TABLE IF NOT EXISTS `admission_updates` (
  `update_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admission_id` INT UNSIGNED NOT NULL,
  `note`         TEXT NOT NULL,
  `condition_status` ENUM('Critical','Serious','Stable','Improving','Recovered') DEFAULT NULL,
  `recorded_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`update_id`),
  KEY `idx_adu_adm` (`admission_id`),
  CONSTRAINT `fk_adu_adm` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`admission_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_adu_by`  FOREIGN KEY (`recorded_by`)  REFERENCES `user`       (`user_id`)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ATTENDANCE (paper ER: ATTENDANCE, staff only) ────────────
CREATE TABLE IF NOT EXISTS `attendance` (
  `attendance_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL COMMENT 'doctor or nurse user',
  `attendance_date` DATE NOT NULL,
  `check_in`        TIME DEFAULT NULL,
  `check_out`       TIME DEFAULT NULL,
  `status`          ENUM('Present','Late','Absent','Leave') NOT NULL DEFAULT 'Present',
  `source`          ENUM('auto','manual') NOT NULL DEFAULT 'auto',
  `note`            VARCHAR(255) DEFAULT NULL,
  `marked_by`       INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `uq_att_user_date` (`user_id`,`attendance_date`),
  KEY `idx_att_date` (`attendance_date`),
  CONSTRAINT `fk_att_user` FOREIGN KEY (`user_id`)   REFERENCES `user` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_by`   FOREIGN KEY (`marked_by`) REFERENCES `user` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ALLOCATION (paper ER: ALLOCATION; Table 1: sanitary-pad management)
CREATE TABLE IF NOT EXISTS `allocations` (
  `distribution_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`        INT UNSIGNED NOT NULL,
  `medicine_id`       INT UNSIGNED NOT NULL COMMENT 'inventory item (category Hygiene)',
  `quantity_issued`   INT UNSIGNED NOT NULL,
  `distribution_date` DATE NOT NULL,
  `issued_by`         INT UNSIGNED DEFAULT NULL,
  `notes`             VARCHAR(255) DEFAULT NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`distribution_id`),
  KEY `idx_alloc_patient_date` (`patient_id`,`distribution_date`),
  CONSTRAINT `fk_alloc_patient`  FOREIGN KEY (`patient_id`)  REFERENCES `patients`  (`patient_id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_alloc_item`     FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`medicine_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_alloc_by`       FOREIGN KEY (`issued_by`)   REFERENCES `user`      (`user_id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- hygiene-pad stock item (only added if missing)
INSERT INTO `medicines` (`medicine_name`,`generic_name`,`category`,`quantity`,`unit`,`expiry_date`,`low_stock_threshold`)
SELECT 'Sanitary Pad','Sanitary napkin','Hygiene',200,'pack','2028-12-31',20
WHERE NOT EXISTS (SELECT 1 FROM `medicines` WHERE `category`='Hygiene' AND `medicine_name`='Sanitary Pad');

COMMIT;
