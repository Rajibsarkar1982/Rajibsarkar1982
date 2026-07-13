<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireLogin();

$expenditure = new Expenditure();
$payment     = new Payment();

$filters = [
    'head'      => $_GET['head']      ?? '',
    'from_date' => $_GET['from_date'] ?? '',
    'to_date'   => $_GET['to_date']   ?? '',
    'status'    => $_GET['status']    ?? '',
];
if ($user['role'] === 'operator') $filters['operator_id'] = $user['id'];

$rows = $expenditure->listAll(array_filter($filters, fn($v) => $v !== ''));

$totalAmount   = 0;
$paidAmount    = 0;
$pendingAmount = 0;
foreach ($rows as $r) {
    $totalAmount += (float)$r['amount'];
    if ($r['status'] === 'approved') {
        if ($r['payment_status'] === 'paid') $paidAmount += (float)$r['amount'];
        else                                  $pendingAmount += (float)$r['amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bill Statement · <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
    <style>
        body { background:#fff; padding:24px; font-family:'Manrope',sans-serif; color:#0f172a; }
        .statement-header { border-bottom:2px solid #0f172a; padding-bottom:16px; margin-bottom:24px; }
        .brand { font-size:22px; font-weight:800; letter-spacing:-0.5px; }
        .st-meta { font-size:12px; color:#475569; }
        table.statement { width:100%; border-collapse:collapse; font-size:13px; }
        table.statement th { background:#0f172a; color:#fff; padding:10px 8px; text-align:left; }
        table.statement td { padding:10px 8px; border-bottom:1px solid #e2e8f0; }
        table.statement tr:nth-child(even) td { background:#f8fafc; }
        .totals { margin-top:20px; }
        .totals td { padding:6px 8px; }
        .totals .label { color:#475569; }
        .totals .value { text-align:right; font-weight:700; font-family:'JetBrains Mono',monospace; }
        .stamp { margin-top:32px; display:flex; justify-content:space-between; }
        .stamp .box { border-top:1px dashed #94a3b8; padding-top:4px; width:200px; text-align:center; color:#64748b; font-size:11px; }
        .print-actions { margin-bottom:16px; }
        @media print {
            .print-actions { display:none; }
            body { padding:0; }
        }
    </style>
</head>
<body>
<div class="print-actions">
    <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save as PDF</button>
    <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/reports/search.php?<?= http_build_query($_GET) ?>">← Back</a>
</div>

<div class="statement-header d-flex justify-content-between align-items-start">
    <div>
        <div class="brand"><?= e(APP_NAME) ?></div>
        <div class="st-meta">Expenditure Statement</div>
    </div>
    <div class="text-end st-meta">
        <div><strong>Generated:</strong> <?= e(date('d M Y, H:i')) ?></div>
        <div><strong>Prepared by:</strong> <?= e($user['name']) ?> (<?= e(ucfirst($user['role'])) ?>)</div>
        <?php if (!empty($filters['head'])): ?><div><strong>Head:</strong> <?= e($filters['head']) ?></div><?php endif; ?>
        <?php if (!empty($filters['from_date']) || !empty($filters['to_date'])): ?>
            <div><strong>Period:</strong> <?= e($filters['from_date'] ?: '…') ?> to <?= e($filters['to_date'] ?: '…') ?></div>
        <?php endif; ?>
    </div>
</div>

<table class="statement">
    <thead>
        <tr>
            <th>#</th><th>Date</th><th>Head / Name</th><th>Operator</th><th class="text-end">Amount</th><th>Approval</th><th>Payment</th><th>Ref#</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center text-muted">No records for the selected filters.</td></tr>
    <?php else: foreach ($rows as $r):
        $p = $r['status'] === 'approved' && $r['payment_status'] === 'paid' ? $payment->findByExpenditureId((int)$r['id']) : null; ?>
        <tr>
            <td>#<?= (int)$r['id'] ?></td>
            <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
            <td><strong><?= e($r['head']) ?></strong>
                <?php if (!empty($r['description'])): ?><br><span style="color:#64748b;font-size:11px"><?= e($r['description']) ?></span><?php endif; ?></td>
            <td><?= e($r['operator_name'] ?? '—') ?></td>
            <td class="text-end" style="font-family:'JetBrains Mono',monospace"><?= number_format((float)$r['amount'], 2) ?></td>
            <td><?= e(ucfirst($r['status'])) ?></td>
            <td><?= $r['status'] === 'approved' ? e(ucfirst($r['payment_status'])) : '—' ?></td>
            <td><?= $p ? e($p['reference_number'] ?? '') : '' ?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>

<table class="totals ms-auto" style="width:340px; margin-left:auto;">
    <tr><td class="label">Total Amount</td><td class="value">₹ <?= number_format($totalAmount, 2) ?></td></tr>
    <tr><td class="label">Paid Amount</td><td class="value" style="color:#059669;">₹ <?= number_format($paidAmount, 2) ?></td></tr>
    <tr><td class="label">Pending Amount</td><td class="value" style="color:#d97706;">₹ <?= number_format($pendingAmount, 2) ?></td></tr>
</table>

<div class="stamp">
    <div class="box">Operator Signature</div>
    <div class="box">Admin / Supervisor Signature</div>
</div>

<p class="st-meta text-center mt-4">This is a computer-generated statement.</p>
</body>
</html>
