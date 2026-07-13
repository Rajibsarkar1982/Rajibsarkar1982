<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireLogin(); // both admin and operator can view reports

$expenditure = new Expenditure();

$period    = $_GET['period']    ?? 'monthly'; // weekly | monthly
$head      = $_GET['head']      ?? '';
$fromDate  = $_GET['from_date'] ?? date('Y-m-01', strtotime('-2 months'));
$toDate    = $_GET['to_date']   ?? date('Y-m-d');

$filters = [
    'head'      => $head ?: null,
    'from_date' => $fromDate ?: null,
    'to_date'   => $toDate ?: null,
];
$totals = $expenditure->totalsByHead($period, array_filter($filters));

$grand = ['total' => 0, 'paid' => 0, 'pending' => 0];
foreach ($totals as $t) {
    $grand['total']   += (float)$t['total'];
    $grand['paid']    += (float)$t['paid'];
    $grand['pending'] += (float)$t['pending'];
}

$pageTitle = 'Reports';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $period === 'weekly' ? 'Weekly' : 'Monthly' ?> Report</h1>
        <p class="page-sub">Totals grouped by head with paid / pending breakdown.</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-outline-secondary" onclick="window.print()" data-testid="print-report">
            <i class="bi bi-printer me-1"></i> Print
        </button>
    </div>
</div>

<div class="card app-card mb-3">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-3">
                <label class="form-label small">Period</label>
                <select name="period" class="form-select" data-testid="report-period">
                    <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                    <option value="weekly"  <?= $period === 'weekly'  ? 'selected' : '' ?>>Weekly</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Head (contains)</label>
                <input type="text" name="head" class="form-control" value="<?= e($head) ?>" data-testid="report-head">
            </div>
            <div class="col-md-2">
                <label class="form-label small">From</label>
                <input type="date" name="from_date" class="form-control" value="<?= e($fromDate) ?>" data-testid="report-from">
            </div>
            <div class="col-md-2">
                <label class="form-label small">To</label>
                <input type="date" name="to_date" class="form-control" value="<?= e($toDate) ?>" data-testid="report-to">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="stat-card stat-total"><div class="stat-label">Total</div>   <div class="stat-value" data-testid="report-total"><?= money($grand['total']) ?></div></div></div>
    <div class="col-md-4"><div class="stat-card stat-approved"><div class="stat-label">Paid</div><div class="stat-value" data-testid="report-paid"><?= money($grand['paid']) ?></div></div></div>
    <div class="col-md-4"><div class="stat-card stat-unpaid"><div class="stat-label">Pending</div><div class="stat-value" data-testid="report-pending"><?= money($grand['pending']) ?></div></div></div>
</div>

<div class="card app-card">
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead><tr>
                <th>Period</th><th>Head</th><th class="text-end">Entries</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Pending</th>
            </tr></thead>
            <tbody data-testid="report-list">
                <?php if (empty($totals)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No data for the selected filters.</td></tr>
                <?php else: foreach ($totals as $t): ?>
                    <tr>
                        <td><code><?= e($t['period']) ?></code></td>
                        <td><strong><?= e($t['head']) ?></strong></td>
                        <td class="text-end"><?= (int)$t['count'] ?></td>
                        <td class="text-end"><?= money((float)$t['total']) ?></td>
                        <td class="text-end text-success"><?= money((float)$t['paid']) ?></td>
                        <td class="text-end text-warning"><?= money((float)$t['pending']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
