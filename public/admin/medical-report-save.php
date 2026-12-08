<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/MedicalReportController.php';
$c = new MedicalReportController('admin');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->save() : redirect(BASE_URL . '/public/admin/medical-report-form.php');
