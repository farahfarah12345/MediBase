-- Upgrade an EXISTING medibase_uni_v2 database (imported from the earlier medibase_v2.sql)
-- to v2.1. Import this in phpMyAdmin with the database medibase_uni_v2 selected, or just run it.
USE `medibase_uni_v2`;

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
