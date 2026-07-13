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
// operators only see their own
if ($user['role'] === 'operator') $filters['operator_id'] = $user['id'];

$hasSearch = !empty(array_filter($filters, fn($v) => $v !== ''));
$rows = $hasSearch ? $expenditure->listAll(array_filter($filters, fn($v) => $v !== '')) : [];

$pageTitle = 'Search & Print Bills';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Search &amp; Print Bills</h1>
        <p class="page-sub">Find bills by head / name and print them like a bank statement.</p>
    </div>
</div>

<div class="card app-card mb-3">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-3">
                <label class="form-label small">Head / Name</label>
                <input type="text" name="head" class="form-control" value="<?= e($filters['head']) ?>" placeholder="e.g. Fuel, Rent" data-testid="search-head">
            </div>
            <div class="col-md-2">
                <label class="form-label small">From</label>
                <input type="date" name="from_date" class="form-control" value="<?= e($filters['from_date']) ?>" data-testid="search-from">
            </div>
            <div class="col-md-2">
                <label class="form-label small">To</label>
                <input type="date" name="to_date" class="form-control" value="<?= e($filters['to_date']) ?>" data-testid="search-to">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Status</label>
                <select class="form-select" name="status" data-testid="search-status">
                    <option value="">All</option>
                    <?php foreach (['pending','approved','rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Search</button>
            </div>
        </form>
    </div>
</div>

<?php if ($hasSearch): ?>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="text-muted small"><?= count($rows) ?> result(s) found</div>
        <?php if (!empty($rows)): ?>
            <a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/reports/print.php?<?= http_build_query($_GET) ?>" target="_blank" data-testid="print-statement">
                <i class="bi bi-printer me-1"></i> Print Statement
            </a>
        <?php endif; ?>
    </div>

    <div class="card app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th>#</th><th>Date</th><th>Head</th><th>Operator</th><th>Amount</th><th>Bill</th><th>Approval</th><th>Payment</th>
                </tr></thead>
                <tbody data-testid="search-results">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No matching bills.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                        <td><strong><?= e($r['head']) ?></strong>
                            <?php if (!empty($r['description'])): ?><br><small class="text-muted"><?= e($r['description']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e($r['operator_name'] ?? '—') ?></td>
                        <td><?= money((float)$r['amount']) ?></td>
                        <td><?php if ($r['bill_file']): ?>
                            <a href="<?= e(billUrl($r['bill_file'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                        <?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td><?= $r['status'] === 'approved' ? statusBadge($r['payment_status']) : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="empty-state">
        <i class="bi bi-search"></i>
        <h4>Search for bills</h4>
        <p>Enter a head, date range, or status above to find and print bills.</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
