<?php
/**
 * Handles IN and OUT attendance submissions (with photo).
 * Expects: name, role (for IN), photo_file OR photo_data, type=in|out, latitude, longitude, hazri (for OUT)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$type = $_POST['type'] ?? '';
$name = trim($_POST['name'] ?? '');
$role = $_POST['role'] ?? 'General';
$lat  = $_POST['latitude']  !== '' ? (float)$_POST['latitude']  : null;
$lng  = $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

if (!$name)                                  json_response(['ok'=>false,'error'=>'Name required'], 422);
if (!in_array($type, ['in','out'], true))    json_response(['ok'=>false,'error'=>'Invalid type'], 422);

// Save photo (file upload OR base64 from camera)
$photo_path = null;
if (!empty($_FILES['photo_file']['name'])) {
    $photo_path = save_uploaded_image($_FILES['photo_file'], $type);
} elseif (!empty($_POST['photo_data'])) {
    $photo_path = save_uploaded_image($_POST['photo_data'], $type);
}
if (!$photo_path) json_response(['ok'=>false,'error'=>'Valid photo required'], 422);

// Find/create user
$user_id = find_or_create_user($pdo, $name, $role);
$today   = date('Y-m-d');
$now     = date('H:i:s');

// Look for today's record
$row = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ? LIMIT 1");
$row->execute([$user_id, $today]);
$rec = $row->fetch();

if ($type === 'in') {
    if ($rec && $rec['in_time']) {
        json_response(['ok'=>false,'error'=>'IN already marked today'], 409);
    }
    if ($rec) {
        $pdo->prepare("UPDATE attendance SET in_time=?, in_photo=?, latitude=?, longitude=? WHERE id=?")
            ->execute([$now, $photo_path, $lat, $lng, $rec['id']]);
    } else {
        $pdo->prepare("INSERT INTO attendance (user_id, date, in_time, in_photo, latitude, longitude, hazri)
                       VALUES (?, ?, ?, ?, ?, ?, 1)")
            ->execute([$user_id, $today, $now, $photo_path, $lat, $lng]);
    }
    json_response(['ok'=>true,'message'=>'IN-Time saved','time'=>$now]);
}

// type === 'out'
$hazri = max(1, min(2, (int)($_POST['hazri'] ?? 1)));
if (!$rec) {
    // No IN today — still allow OUT (rare but possible)
    $pdo->prepare("INSERT INTO attendance (user_id, date, out_time, out_photo, hazri, latitude, longitude)
                   VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$user_id, $today, $now, $photo_path, $hazri, $lat, $lng]);
} else {
    if ($rec['out_time']) json_response(['ok'=>false,'error'=>'OUT already marked today'], 409);
    $pdo->prepare("UPDATE attendance SET out_time=?, out_photo=?, hazri=? WHERE id=?")
        ->execute([$now, $photo_path, $hazri, $rec['id']]);
}
json_response(['ok'=>true,'message'=>'OUT-Time saved','time'=>$now,'hazri'=>$hazri]);
