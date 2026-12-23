<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/db.php';
require_once __DIR__ . '/../../backend/helpers.php';

start_app_session();
$currentUser = current_user();
