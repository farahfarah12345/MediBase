<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/AttendanceController.php';
$c = new AttendanceController('doctor');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->checkout() : redirect(BASE_URL . '/public/doctor/attendance.php');
