<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

redirect(is_logged_in() ? APP_URL . '/dashboard.php' : APP_URL . '/login.php');
