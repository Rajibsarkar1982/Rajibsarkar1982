<?php
/** Manual Out-Time entry (no photo required) */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$name     = trim($_POST['name'] ?? '');
$role     = $_POST['role'] ?? 'General';
$date     = $_POST['date'] ?? date('Y-m-d');
$out_time = $_POST['out_time'] ?? date('H:i:s');
$hazri    = max(1, min(2, (int)($_POST['hazri'] ?? 1)));

if (!$name) json_response(['ok'=>false,'error'=>'Name required'], 422);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_response(['ok'=>false,'error'=>'Invalid date'], 422);
if (strlen($out_time) === 5) $out_time .= ':00';

$user_id = find_or_create_user($pdo, $name, $role);

$row = $pdo->prepare("SELECT id FROM attendance WHERE user_id=? AND date=? LIMIT 1");
$row->execute([$user_id, $date]);
$rec = $row->fetch();

if ($rec) {
    $pdo->prepare("UPDATE attendance SET out_time=?, hazri=?, is_manual=1 WHERE id=?")
        ->execute([$out_time, $hazri, $rec['id']]);
} else {
    $pdo->prepare("INSERT INTO attendance (user_id, date, out_time, hazri, is_manual)
                   VALUES (?, ?, ?, ?, 1)")
        ->execute([$user_id, $date, $out_time, $hazri]);
}
json_response(['ok'=>true,'message'=>'Manual entry saved']);
