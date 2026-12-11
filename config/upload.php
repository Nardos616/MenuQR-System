<?php

// ============================================================
// MenuQR - Image Upload Helper
// Call handleImageUpload() when processing a food item form.
// ============================================================

/**
 * Validates and moves an uploaded image file.
 *
 * @param  array       $fileInput   The $_FILES['image'] array for this upload.
 * @param  string|null $oldFilename Existing filename to delete on success (edit page).
 * @return array ['filename' => string|null, 'error' => string|null]
 */
function handleImageUpload(array $fileInput, ?string $oldFilename = null): array
{
    // No file chosen — not an error; caller decides whether it's required
    if ($fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }

    // PHP upload error
    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        return ['filename' => null, 'error' => 'Upload failed. Please try again.'];
    }

    // Size limit: 2 MB
    $maxBytes = 2 * 1024 * 1024;
    if ($fileInput['size'] > $maxBytes) {
        return ['filename' => null, 'error' => 'Image must be 2 MB or smaller.'];
    }

    // Allowed MIME types (checked against actual file content, not the extension)
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($fileInput['tmp_name']);

    if (!in_array($mime, $allowed, true)) {
        return ['filename' => null, 'error' => 'Only JPG, PNG, GIF, and WebP images are allowed.'];
    }

    // Extension map
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    // Generate a unique filename so collisions are impossible
    $ext      = $extensions[$mime];
    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destDir  = __DIR__ . '/../uploads/menu/';
    $destPath = $destDir . $filename;

    if (!move_uploaded_file($fileInput['tmp_name'], $destPath)) {
        return ['filename' => null, 'error' => 'Could not save the uploaded file. Check folder permissions.'];
    }

    // Delete the old image if one existed
    if ($oldFilename) {
        $oldPath = $destDir . $oldFilename;
        if (file_exists($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['filename' => $filename, 'error' => null];
}
