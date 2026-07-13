<?php
/**
 * Bootstrap - single entry point loaded by every page.
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/classes/JWT.php';
require_once dirname(__DIR__) . '/classes/Auth.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/Expenditure.php';
require_once dirname(__DIR__) . '/classes/Payment.php';
require_once __DIR__ . '/functions.php';

$auth = new Auth();
