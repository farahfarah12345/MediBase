<?php
// Any logged-in role; the controller enforces per-report permissions.
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/MedicalReportController.php';
requireLogin();
(new MedicalReportController($_SESSION['role']))->printPage();
