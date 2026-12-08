<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/AttendanceController.php';
$c = new AttendanceController('admin');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->mark() : redirect(BASE_URL . '/public/admin/attendance.php');
