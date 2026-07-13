<?php
$user = $auth->user();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = currentPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono&display=swap" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if ($user): ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(BASE_URL) ?>/dashboard.php">
            <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
            <span class="brand-text d-none d-sm-inline">DEMS</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="d-none d-lg-flex ms-auto align-items-center gap-3">
            <span class="badge badge-role"><?= e(ucfirst($user['role'])) ?></span>
            <div class="user-chip">
                <div class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <div class="d-flex flex-column">
                    <span class="user-name"><?= e($user['name']) ?></span>
                    <span class="user-email"><?= e($user['email']) ?></span>
                </div>
            </div>
            <a class="btn btn-outline-light btn-sm" href="<?= e(BASE_URL) ?>/logout.php" data-testid="logout-btn">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="d-flex">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="app-main flex-grow-1">
        <div class="container-fluid p-3 p-lg-4">
            <?= renderFlash() ?>
<?php else: ?>
<main class="auth-main">
<?php endif; ?>
