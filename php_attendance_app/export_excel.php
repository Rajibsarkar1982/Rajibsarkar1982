<?php
/**
 * Export attendance report as .xls (HTML-based, opens cleanly in Excel)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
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
        FROM attendance a JOIN users u ON u.id=a.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.date DESC, a.in_time DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$total_hazri = 0;
foreach ($rows as $r) $total_hazri += (int)$r['hazri'];

$filename = 'attendance_' . $from . '_to_' . $to . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
?>
<html><head><meta charset="utf-8"></head><body>
<table border="1" cellspacing="0" cellpadding="6">
  <thead>
    <tr style="background:#222;color:#fff;font-weight:bold">
      <th>#</th><th>Date</th><th>Name</th><th>Role</th>
      <th>In-Time</th><th>Out-Time</th><th>Hazri</th><th>Manual</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><?= clean($r['date']) ?></td>
      <td><?= clean($r['name']) ?></td>
      <td><?= clean($r['role']) ?></td>
      <td><?= clean($r['in_time']  ?? '—') ?></td>
      <td><?= clean($r['out_time'] ?? '—') ?></td>
      <td><?= (int)$r['hazri'] ?></td>
      <td><?= $r['is_manual'] ? 'Yes' : 'No' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr style="background:#ffe28a;font-weight:bold">
      <td colspan="6" align="right">Total Hazri:</td>
      <td colspan="2"><?= $total_hazri ?></td>
    </tr>
  </tfoot>
</table>
</body></html>
