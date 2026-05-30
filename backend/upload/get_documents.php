<?php
/**
 * GET /backend/upload/get_documents.php
 * Fetch all documents uploaded by the authenticated client
 */
require_once __DIR__ . '/../../config/config.php';

$user = requireAuth('client');
$pdo  = Database::getConnection();

$stmt = $pdo->prepare(
    'SELECT id, policy_id, doc_type, original_name, file_size, mime_type, validation_status, admin_note, uploaded_at, validated_at
     FROM documents
     WHERE user_id = ?
     ORDER BY uploaded_at DESC'
);
$stmt->execute([$user['id']]);
$docs = $stmt->fetchAll();

jsonResponse(true, 'Documents retrieved.', ['documents' => $docs]);
