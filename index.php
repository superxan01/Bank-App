<?php
/*
README:
1. Import db.sql into your MySQL server (e.g. via phpMyAdmin).
2. Set your DB credentials in /src/config.php.
*/
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';

if (is_authed()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
