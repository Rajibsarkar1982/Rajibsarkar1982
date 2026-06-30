<?php
/** Returns attendance rows + total Hazri for filters */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$name = trim($_GET['name'] ?? '');
$role = $_GET['role'] ?? '';
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$where  = ['a.date BETWEEN ? AND ?'];
$params = [$from, $to];

if ($name !== '') { $where[] = 'u.name LIKE ?'; $params[] = '%' . $name . '%'; }
if (in_array($role, ['Mistry','Helper','General'], true)) { $where[] = 'u.role = ?'; $params[] = $role; }

$sql = "SELECT a.*, u.name, u.role
        FROM attendance a
        JOIN users u ON u.id = a.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.date DESC, a.in_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$total_hazri = 0;
foreach ($rows as $r) $total_hazri += (int)$r['hazri'];

json_response([
    'ok'          => true,
    'rows'        => $rows,
    'total_hazri' => $total_hazri,
    'count'       => count($rows),
]);
