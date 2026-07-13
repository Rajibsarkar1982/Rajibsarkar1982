<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($auth->check()) {
    redirect(BASE_URL . '/dashboard.php');
}
redirect(BASE_URL . '/login.php');
