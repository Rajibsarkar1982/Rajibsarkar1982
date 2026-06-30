<?php
/** Returns names for datalist autocomplete */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$rows = $pdo->query("SELECT name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
json_response(['ok'=>true,'names'=>$rows]);
