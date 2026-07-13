<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$auth->logout();
flash('login', 'You have been signed out.', 'info');
redirect(BASE_URL . '/login.php');
