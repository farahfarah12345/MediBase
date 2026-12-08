<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/controllers/AllocationController.php';
$c = new AllocationController('nurse');
$_SERVER['REQUEST_METHOD'] === 'POST' ? $c->issue() : redirect(BASE_URL . '/public/nurse/allocations.php');
