<?php
$user = $auth->user();
if (!$user) return;
$role = $user['role'];
$curr = currentPage();
?>
<div class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sideNav">
    <div class="offcanvas-header d-lg-none">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sideNav"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="sidebar-inner p-3">
            <p class="sidebar-label">Overview</p>
            <a href="<?= e(BASE_URL) ?>/dashboard.php" class="side-link <?= activeIf($curr, 'dashboard.php') ?>" data-testid="nav-dashboard">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>

            <?php if ($role === 'operator'): ?>
                <p class="sidebar-label mt-3">Operator</p>
                <a href="<?= e(BASE_URL) ?>/operator/add_expenditure.php" class="side-link <?= activeIf($curr, 'add_expenditure.php') ?>" data-testid="nav-add-expenditure">
                    <i class="bi bi-plus-circle"></i><span>Add Expenditure</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/operator/my_expenditures.php" class="side-link <?= activeIf($curr, 'my_expenditures.php') ?>" data-testid="nav-my-expenditures">
                    <i class="bi bi-list-check"></i><span>My Expenditures</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/operator/pending_payments.php" class="side-link <?= activeIf($curr, 'pending_payments.php') ?>" data-testid="nav-pending-payments">
                    <i class="bi bi-clock-history"></i><span>Pending Payments</span>
                </a>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <p class="sidebar-label mt-3">Admin</p>
                <a href="<?= e(BASE_URL) ?>/admin/approvals.php" class="side-link <?= activeIf($curr, 'approvals.php') ?>" data-testid="nav-approvals">
                    <i class="bi bi-check2-square"></i><span>Approvals</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="side-link <?= activeIf($curr, 'payments.php') ?>" data-testid="nav-payments">
                    <i class="bi bi-cash-coin"></i><span>Payments</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/admin/users.php" class="side-link <?= activeIf($curr, 'users.php') ?>" data-testid="nav-users">
                    <i class="bi bi-people"></i><span>Users</span>
                </a>
            <?php endif; ?>

            <p class="sidebar-label mt-3">Reports</p>
            <a href="<?= e(BASE_URL) ?>/admin/reports.php" class="side-link <?= activeIf($curr, 'reports.php') ?>" data-testid="nav-reports">
                <i class="bi bi-bar-chart-line"></i><span>Weekly / Monthly</span>
            </a>
            <a href="<?= e(BASE_URL) ?>/reports/search.php" class="side-link <?= activeIf($curr, 'search.php') ?>" data-testid="nav-search">
                <i class="bi bi-search"></i><span>Search &amp; Print</span>
            </a>

            <div class="sidebar-footer mt-4">
                <a class="btn btn-sm btn-outline-danger w-100 d-lg-none" href="<?= e(BASE_URL) ?>/logout.php">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>
