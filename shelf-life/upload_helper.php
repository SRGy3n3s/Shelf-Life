<?php
/**
 * Validates and moves an uploaded image into shelf-life/uploads/.
 * Returns the generated filename on success, or null if no file was uploaded.
 * Appends validation errors to $errors if an invalid file is submitted.
 */
function handleMediaImageUpload(string $fieldName, array &$errors): ?string {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fieldName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Image upload failed (error code: {$file['error']}).";
        return null;
    }

    // Limit file size to 5 MB
    $maxBytes = 5 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        $errors[] = "Image must be 5 MB or smaller.";
        return null;
    }

    // Inspect actual file contents using finfo rather than trusting the file extension
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!array_key_exists($mimeType, $allowedTypes)) {
        $errors[] = "Only JPG, PNG, WebP, or GIF images are allowed.";
        return null;
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate a unique name to prevent collisions and path traversal
    $newFilename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    $destination = $uploadDir . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $errors[] = "Could not save the uploaded image to the server.";
        return null;
    }

    return $newFilename;
}

/**
 * Deletes a stored image file from shelf-life/uploads/ if it exists.
 */
function deleteMediaImage(?string $filename): void {
    if (!$filename) {
        return;
    }
    $safeName = basename($filename);
    $fullPath = __DIR__ . '/uploads/' . $safeName;
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}