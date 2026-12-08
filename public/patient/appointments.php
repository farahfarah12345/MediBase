<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/PatientController.php';
$c = new PatientController();
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->cancelAppointment() : $c->myAppointments();
