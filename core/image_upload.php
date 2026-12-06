<?php
require_once __DIR__ . '/core.php';

function handle_image_upload($fileField, $subDir)
{
    if (!isset($_FILES[$fileField]) || !is_array($_FILES[$fileField])) {
        return null;
    }

    $file = $_FILES[$fileField];
    $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (error code ' . $errorCode . ').');
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if ((int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > $maxBytes) {
        throw new RuntimeException('Image must be larger than 0 bytes and at most 5 MB.');
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpPath) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
    }

    $safeSubDir = trim($subDir, '/\\');
    $targetDir = dirname(__DIR__) . '/uploads/' . $safeSubDir;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Could not create upload directory: uploads/' . $safeSubDir);
    }

    $ext = $allowedMimes[$mime];
    $filename = $safeSubDir . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
    $destPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('Failed to save uploaded image.');
    }

    return 'uploads/' . $safeSubDir . '/' . $filename;
}

function delete_uploaded_image($relativePath)
{
    if (!is_string($relativePath) || $relativePath === '') {
        return;
    }

    $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (strpos($normalized, 'uploads/') !== 0) {
        return;
    }

    $fullPath = dirname(__DIR__) . '/' . $normalized;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function image_url($relativePath)
{
    if (!is_string($relativePath) || trim($relativePath) === '') {
        return null;
    }
    return BASE_URL . '/' . ltrim(str_replace('\\', '/', $relativePath), '/');
}