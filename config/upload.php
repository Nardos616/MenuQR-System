<?php

function handleImageUpload(array $fileInput, ?string $oldFilename = null): array
{

    if ($fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }

    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        return ['filename' => null, 'error' => 'Upload failed. Please try again.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if ($fileInput['size'] > $maxBytes) {
        return ['filename' => null, 'error' => 'Image must be 2 MB or smaller.'];
    }

    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($fileInput['tmp_name']);

    if (!in_array($mime, $allowed, true)) {
        return ['filename' => null, 'error' => 'Only JPG, PNG, GIF, and WebP images are allowed.'];
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $ext      = $extensions[$mime];
    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destDir  = __DIR__ . '/../uploads/menu/';
    $destPath = $destDir . $filename;

    if (!move_uploaded_file($fileInput['tmp_name'], $destPath)) {
        return ['filename' => null, 'error' => 'Could not save the uploaded file. Check folder permissions.'];
    }

    if ($oldFilename) {
        $oldPath = $destDir . $oldFilename;
        if (file_exists($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['filename' => $filename, 'error' => null];
}
