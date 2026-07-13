<?php
/**
 * Global helper functions
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function money(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

function flash(string $key, ?string $message = null, string $type = 'info'): ?array
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $data = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $data;
    }
    return null;
}

function renderFlash(): string
{
    $out = '';
    if (!empty($_SESSION['_flash'])) {
        foreach ($_SESSION['_flash'] as $key => $data) {
            $type = e($data['type']);
            $msg  = e($data['message']);
            $out .= "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">
                        <i class=\"bi bi-info-circle me-2\"></i>{$msg}
                        <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                     </div>";
        }
        $_SESSION['_flash'] = [];
    }
    return $out;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    return isset($_POST['_csrf'], $_SESSION['_csrf']) &&
           hash_equals($_SESSION['_csrf'], $_POST['_csrf']);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function old(string $key, $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function keepOld(): void
{
    $_SESSION['_old'] = $_POST;
}

function clearOld(): void
{
    unset($_SESSION['_old']);
}

function statusBadge(string $status): string
{
    $map = [
        'pending'  => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'paid'     => 'success',
    ];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $color . '">' . e(ucfirst($status)) . '</span>';
}

function handleFileUpload(string $inputName): ?string
{
    if (empty($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$inputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File is too large (max 5 MB).');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('File type not allowed. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME_TYPES, true)) {
        throw new RuntimeException('Detected MIME type not allowed: ' . $mime);
    }

    if (!is_dir(BILLS_PATH)) {
        mkdir(BILLS_PATH, 0755, true);
    }

    $safe = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = BILLS_PATH . '/' . $safe;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }

    return $safe;
}

function billUrl(?string $filename): ?string
{
    return $filename ? UPLOADS_URL . '/bills/' . rawurlencode($filename) : null;
}

function activeIf(string $current, string $test): string
{
    return $current === $test ? 'active' : '';
}

function currentPage(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}
