<?php
/**
 * PDF export — opens a print-friendly HTML page that auto-triggers
 * browser print dialog. User chooses "Save as PDF". Dependency-free.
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
?>
<!doctype html>
<html><head>
<meta charset="utf-8">
<title>Attendance Report PDF</title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#222;padding:18px;}
  h2{margin:0 0 4px;}
  .meta{color:#555;font-size:12px;margin-bottom:14px;}
  table{width:100%;border-collapse:collapse;font-size:12px;}
  th,td{border:1px solid #aaa;padding:6px 8px;text-align:left;}
  th{background:#222;color:#fff;}
  img.thumb{width:34px;height:34px;object-fit:cover;border-radius:3px;}
  tfoot td{background:#ffe28a;font-weight:bold;}
  .no-print{margin:12px 0;}
  @media print {.no-print{display:none;}}
</style>
</head><body>
<div class="no-print">
  <button onclick="window.print()" style="padding:8px 14px;font-size:14px;background:#222;color:#fff;border:0;border-radius:4px;cursor:pointer">
    Print / Save as PDF
  </button>
  <a href="index.php" style="margin-left:10px">← Back</a>
</div>
<h2>Daily Attendance Report</h2>
<div class="meta">
  Period: <strong><?= clean($from) ?></strong> to <strong><?= clean($to) ?></strong>
  <?php if ($role): ?> &middot; Role: <strong><?= clean($role) ?></strong><?php endif; ?>
  <?php if ($name): ?> &middot; Name: <strong><?= clean($name) ?></strong><?php endif; ?>
  &middot; Generated: <?= date('d M Y H:i') ?>
</div>
<table>
  <thead><tr>
    <th>#</th><th>Date</th><th>Name</th><th>Role</th>
    <th>In</th><th>Out</th><th>Hazri</th>
    <th>In&nbsp;Photo</th><th>Out&nbsp;Photo</th>
  </tr></thead>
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
      <td><?php if ($r['in_photo']):  ?><img class="thumb" src="<?= clean($r['in_photo'])  ?>"><?php else: echo '—'; endif; ?></td>
      <td><?php if ($r['out_photo']): ?><img class="thumb" src="<?= clean($r['out_photo']) ?>"><?php else: echo '—'; endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="9" style="text-align:center;color:#888">No records</td></tr>
  <?php endif; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="6" style="text-align:right">Total Hazri:</td>
        <td colspan="3"><?= $total_hazri ?></td></tr>
  </tfoot>
</table>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),400));</script>
</body></html>
