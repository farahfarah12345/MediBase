<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/AdmissionController.php';
$c = new AdmissionController('nurse');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->discharge() : redirect(BASE_URL . '/public/nurse/admissions.php');
