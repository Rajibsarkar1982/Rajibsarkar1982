<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('operator');

$expenditure = new Expenditure();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid session. Please refresh and try again.';
    } else {
        $head        = trim($_POST['head'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $amountRaw   = trim($_POST['amount'] ?? '');
        $date        = trim($_POST['expenditure_date'] ?? '');

        if ($head === '')                                 $errors[] = 'Head / name is required.';
        if (!is_numeric($amountRaw) || (float)$amountRaw <= 0) $errors[] = 'Amount must be a positive number.';
        if ($date === '' || !strtotime($date))            $errors[] = 'Please choose a valid date.';

        $billFile = null;
        try {
            $billFile = handleFileUpload('bill_file');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        if (empty($errors)) {
            $id = $expenditure->create([
                'head'             => $head,
                'description'      => $description ?: null,
                'amount'           => (float)$amountRaw,
                'bill_file'        => $billFile,
                'operator_id'      => $user['id'],
                'expenditure_date' => date('Y-m-d', strtotime($date)),
            ]);
            clearOld();
            flash('exp', 'Expenditure #' . $id . ' submitted for approval.', 'success');
            redirect(BASE_URL . '/operator/my_expenditures.php');
        }
        keepOld();
    }
}

$pageTitle = 'Add Expenditure';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">New Expenditure</h1>
        <p class="page-sub">Enter expenditure details. It will be sent to the Admin for approval.</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card app-card">
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" data-testid="form-errors">
                        <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Head / Name <span class="text-danger">*</span></label>
                            <input type="text" name="head" class="form-control" value="<?= old('head') ?>"
                                   placeholder="e.g. Office Supplies, Fuel, Rent" required data-testid="head-input" maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control"
                                   value="<?= old('amount') ?>" required data-testid="amount-input">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expenditure Date <span class="text-danger">*</span></label>
                            <input type="date" name="expenditure_date" class="form-control"
                                   value="<?= old('expenditure_date', date('Y-m-d')) ?>" required data-testid="date-input">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Bill Upload <span class="text-muted">(PDF / Image, max 5 MB)</span></label>
                            <input type="file" name="bill_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" data-testid="bill-input">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description / Notes</label>
                            <textarea name="description" class="form-control" rows="3" data-testid="description-input"
                                      placeholder="Optional notes for the admin"><?= old('description') ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary" type="submit" data-testid="submit-expenditure">
                            <i class="bi bi-send-check me-1"></i> Submit for approval
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/dashboard.php">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card app-card app-tips">
            <div class="card-body">
                <h6><i class="bi bi-lightbulb me-2"></i>Tips</h6>
                <ul class="small text-muted mb-0">
                    <li>Use a clear head name — you can filter reports by this later.</li>
                    <li>Attach the bill (PDF or photo) so admin can verify quickly.</li>
                    <li>Once submitted, an entry cannot be edited until it's rejected.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php clearOld(); include __DIR__ . '/../../includes/footer.php'; ?>
