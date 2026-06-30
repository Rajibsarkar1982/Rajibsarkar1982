<?php
/**
 * Shared helper functions
 */

require_once __DIR__ . '/../config/database.php';

const UPLOAD_DIR_REL = 'uploads/';
const UPLOAD_DIR_ABS = __DIR__ . '/../uploads/';
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB
const ALLOWED_IMAGE_MIME = ['image/jpeg', 'image/png', 'image/webp'];
const ALLOWED_IMAGE_EXT  = ['jpg', 'jpeg', 'png', 'webp'];

/**
 * Validate and save an uploaded image file. Returns relative path or null.
 * Accepts:
 *   - a standard $_FILES[...] array, OR
 *   - a base64 data-URI string ("data:image/jpeg;base64,...") for selfie captures.
 */
function save_uploaded_image($input, string $prefix = 'img'): ?string {
    if (!is_dir(UPLOAD_DIR_ABS)) {
        @mkdir(UPLOAD_DIR_ABS, 0775, true);
    }

    // Case 1: base64 data URI (webcam capture)
    if (is_string($input) && strpos($input, 'data:image/') === 0) {
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,#i', $input, $m)) {
            return null;
        }
        $ext  = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $data = substr($input, strpos($input, ',') + 1);
        $bin  = base64_decode($data, true);
        if ($bin === false || strlen($bin) > MAX_UPLOAD_BYTES) return null;

        $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $path = UPLOAD_DIR_ABS . $name;
        if (file_put_contents($path, $bin) === false) return null;
        return UPLOAD_DIR_REL . $name;
    }

    // Case 2: $_FILES array
    if (!is_array($input) || !isset($input['tmp_name']) || $input['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($input['size'] > MAX_UPLOAD_BYTES) return null;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($input['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_MIME, true)) return null;

    $ext = strtolower(pathinfo($input['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) return null;

    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $path = UPLOAD_DIR_ABS . $name;
    if (!move_uploaded_file($input['tmp_name'], $path)) return null;
    return UPLOAD_DIR_REL . $name;
}

function json_response($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function clean(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function find_or_create_user(PDO $pdo, string $name, string $role = 'General'): int {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE name = ? LIMIT 1");
    $stmt->execute([$name]);
    $row = $stmt->fetch();
    if ($row) return (int)$row['id'];

    $ins = $pdo->prepare("INSERT INTO users (name, role) VALUES (?, ?)");
    $ins->execute([$name, $role]);
    return (int)$pdo->lastInsertId();
}
