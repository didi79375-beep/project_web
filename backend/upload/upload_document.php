<?php
/**
 * POST /backend/upload/upload_document.php
 * Secure file upload for insurance documents
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$user = requireAuth('client');

// ─── Validate POST fields ──────────────────────────────────
$policyId = isset($_POST['policy_id']) ? (int)$_POST['policy_id'] : null;
$docType        = $_POST['doc_type'] ?? '';

$allowedTypes = ['id_card', 'driver_license', 'vehicle_registration', 'vehicle_photo', 'other'];
if (!in_array($docType, $allowedTypes)) {
    jsonResponse(false, 'Invalid document type.', [], 422);
}

// ─── Validate uploaded file ────────────────────────────────
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'File too large (server limit).',
        UPLOAD_ERR_FORM_SIZE  => 'File too large (form limit).',
        UPLOAD_ERR_PARTIAL    => 'File only partially uploaded.',
        UPLOAD_ERR_NO_FILE    => 'No file uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        UPLOAD_ERR_EXTENSION  => 'File upload stopped by extension.',
    ];
    $errCode = $_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE;
    jsonResponse(false, $errors[$errCode] ?? 'Unknown upload error.', [], 400);
}

$file     = $_FILES['document'];
$origName = basename($file['name']);
$tmpPath  = $file['tmp_name'];
$fileSize = $file['size'];

// Size check
if ($fileSize > UPLOAD_MAX_SIZE) {
    jsonResponse(false, 'File size exceeds 5MB limit.', [], 413);
}

// MIME type validation using finfo (not just extension)
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($tmpPath);

if (!in_array($mimeType, ALLOWED_MIMES)) {
    jsonResponse(false, 'Invalid file type. Allowed: PDF, JPG, PNG, WEBP.', [], 415);
}

// Extension check (double check)
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXT)) {
    jsonResponse(false, 'Invalid file extension.', [], 415);
}

// ─── Generate safe filename ────────────────────────────────
$storedName = sprintf(
    '%s_%d_%s.%s',
    $docType,
    $user['id'],
    bin2hex(random_bytes(8)),
    $ext
);
$destPath = UPLOAD_DIR . $storedName;

// Ensure upload directory exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!move_uploaded_file($tmpPath, $destPath)) {
    jsonResponse(false, 'Failed to save the file. Please try again.', [], 500);
}

// ─── Save record ───────────────────────────────────────────
$pdo  = Database::getConnection();
$stmt = $pdo->prepare(
    'INSERT INTO documents
         (user_id, policy_id, doc_type, original_name, stored_name, file_path, file_size, mime_type)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user['id'],
    $policyId,
    $docType,
    $origName,
    $storedName,
    'uploads/' . $storedName,
    $fileSize,
    $mimeType,
]);
$docId = (int)$pdo->lastInsertId();

jsonResponse(true, 'Document uploaded successfully. Awaiting admin validation.', [
    'document_id' => $docId,
    'file_name'   => $origName,
    'doc_type'    => $docType,
    'status'      => 'pending',
], 201);
