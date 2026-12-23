<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

start_app_session();
$_SESSION = [];
session_regenerate_id(true);

set_flash('success', 'You have been signed out.');
header('Location: ../frontend/login.php');
exit;
