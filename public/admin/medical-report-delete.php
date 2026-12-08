<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/MedicalReportController.php';
$c = new MedicalReportController('admin');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->delete() : redirect(BASE_URL . '/public/admin/medical-reports.php');
