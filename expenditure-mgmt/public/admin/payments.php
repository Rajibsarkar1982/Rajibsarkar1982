<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('admin');

$expenditure = new Expenditure();
$payment     = new Payment();
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $expId  = (int)($_POST['expenditure_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = trim($_POST['payment_method'] ?? '');
    $ref    = trim($_POST['reference_number'] ?? '');
    $pdate  = trim($_POST['payment_date'] ?? '');
    $notes  = trim($_POST['notes'] ?? '');

    $exp = $expenditure->findById($expId);
    if (!$exp || $exp['status'] !== 'approved')           $errors[] = 'Invalid or non-approved expenditure.';
    if ($exp && $exp['payment_status'] === 'paid')        $errors[] = 'This expenditure is already marked as paid.';
    if ($amount <= 0)                                     $errors[] = 'Amount must be greater than zero.';
    if ($pdate === '' || !strtotime($pdate))              $errors[] = 'Please choose a valid payment date.';

    if (empty($errors)) {
        $payment->create([
            'expenditure_id'    => $expId,
            'amount'            => $amount,
            'payment_method'    => $method ?: null,
            'reference_number'  => $ref ?: null,
            'payment_date'      => date('Y-m-d', strtotime($pdate)),
            'notes'             => $notes ?: null,
            'paid_by'           => (int)$user['id'],
        ]);
        flash('pay', 'Payment recorded for expenditure #' . $expId . '.', 'success');
        redirect(BASE_URL . '/admin/payments.php');
    }
}

$unpaid = $expenditure->listAll(['status' => 'approved', 'payment_status' => 'pending']);
$paid   = $expenditure->listAll(['status' => 'approved', 'payment_status' => 'paid']);

$pageTitle = 'Payments';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Payment Management</h1>
        <p class="page-sub">Record payments against approved expenditures.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<ul class="nav nav-tabs app-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-unpaid" data-testid="tab-unpaid">
        Unpaid <span class="badge bg-warning text-dark ms-1"><?= count($unpaid) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-paid" data-testid="tab-paid">
        Paid <span class="badge bg-success ms-1"><?= count($paid) ?></span></button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-unpaid">
        <div class="card app-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <th>#</th><th>Date</th><th>Head</th><th>Operator</th><th>Amount</th><th class="text-end">Action</th>
                    </tr></thead>
                    <tbody data-testid="unpaid-list">
                    <?php if (empty($unpaid)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No unpaid approvals.</td></tr>
                    <?php else: foreach ($unpaid as $r): ?>
                        <tr>
                            <td>#<?= (int)$r['id'] ?></td>
                            <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                            <td><strong><?= e($r['head']) ?></strong></td>
                            <td><?= e($r['operator_name']) ?></td>
                            <td><?= money((float)$r['amount']) ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-primary"
                                        onclick='openPay(<?= (int)$r['id'] ?>, <?= (float)$r['amount'] ?>, <?= json_encode($r['head']) ?>)'
                                        data-testid="pay-btn-<?= (int)$r['id'] ?>">
                                    <i class="bi bi-cash-coin me-1"></i> Record Payment
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-paid">
        <div class="card app-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <th>#</th><th>Date</th><th>Head</th><th>Operator</th><th>Amount</th><th>Paid On</th>
                    </tr></thead>
                    <tbody data-testid="paid-list">
                    <?php if (empty($paid)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments yet.</td></tr>
                    <?php else: foreach ($paid as $r):
                        $p = $payment->findByExpenditureId((int)$r['id']); ?>
                        <tr>
                            <td>#<?= (int)$r['id'] ?></td>
                            <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                            <td><strong><?= e($r['head']) ?></strong></td>
                            <td><?= e($r['operator_name']) ?></td>
                            <td><?= money((float)$r['amount']) ?></td>
                            <td><?= $p ? e(date('d M Y', strtotime($p['payment_date']))) : '—' ?>
                                <?php if ($p && $p['reference_number']): ?><br><small class="text-muted">Ref: <?= e($p['reference_number']) ?></small><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="expenditure_id" id="payExpId">
            <div class="modal-header">
                <h5 class="modal-title">Record Payment — <span id="payHead"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Amount</label>
                        <input type="number" step="0.01" name="amount" id="payAmount" class="form-control" required data-testid="pay-amount">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required data-testid="pay-date">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Method</label>
                        <select name="payment_method" class="form-select" data-testid="pay-method">
                            <option value="">Select…</option>
                            <option>Cash</option><option>Bank Transfer</option>
                            <option>UPI</option><option>Cheque</option><option>Card</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference #</label>
                        <input type="text" name="reference_number" class="form-control" data-testid="pay-ref">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" data-testid="pay-notes"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" data-testid="pay-submit">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPay(id, amount, head) {
    document.getElementById('payExpId').value = id;
    document.getElementById('payAmount').value = amount;
    document.getElementById('payHead').innerText = head + ' (#' + id + ')';
    new bootstrap.Modal(document.getElementById('payModal')).show();
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
