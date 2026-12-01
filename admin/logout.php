<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

forget_admin_login();
$_SESSION = [];
session_regenerate_id(true);
flash('You have been logged out.');
redirect('login.php');
