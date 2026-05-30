<?php
/**
 * GET/PUT /backend/admin/documents.php
 * Admin: list and validate uploaded documents
 */
require_once __DIR__ . '/../../config/config.php';
requireAuth('admin');

$pdo    = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT d.*, u.full_name, u.email,
                q.vehicle_make, q.vehicle_model, q.vehicle_year, q.vehicle_vin
         FROM documents d
         JOIN users u ON u.id = d.user_id
         LEFT JOIN policies s ON s.id = d.policy_id
         LEFT JOIN quotes q ON q.id = s.quote_id
         ORDER BY d.uploaded_at DESC'
    );
    jsonResponse(true, 'Documents retrieved.', ['documents' => $stmt->fetchAll()]);
}

if ($method === 'PUT') {
    $input  = json_decode(file_get_contents('php://input'), true);
    $docId  = (int)($input['document_id']      ?? 0);
    $status = $input['validation_status']       ?? '';
    $note   = sanitize($input['admin_note']     ?? '');

    $validStatuses = ['validated', 'rejected', 'pending'];
    if ($docId <= 0 || !in_array($status, $validStatuses)) {
        jsonResponse(false, 'Invalid document ID or status.', [], 422);
    }

    // Fetch document and user details for notification
    $stmt = $pdo->prepare('SELECT d.*, u.full_name, u.email, u.phone FROM documents d JOIN users u ON u.id = d.user_id WHERE d.id = ?');
    $stmt->execute([$docId]);
    $doc = $stmt->fetch();

    if (!$doc) {
        jsonResponse(false, 'Document not found.', [], 404);
    }

    $validatedAt = in_array($status, ['validated','rejected']) ? date('Y-m-d H:i:s') : null;

    $pdo->prepare(
        'UPDATE documents SET validation_status=?, admin_note=?, validated_at=? WHERE id=?'
    )->execute([$status, $note, $validatedAt, $docId]);

    // ─── Send Notification ───────────────────────────────────
    if (in_array($status, ['validated', 'rejected'])) {
        require_once __DIR__ . '/../utils/notification.php';
        $docName = str_replace('_', ' ', $doc['doc_type']);
        $subject = "Document Verification: " . ucfirst($status);
        
        $statusEmoji = ($status === 'validated') ? '✅' : '❌';
        $statusText = ($status === 'validated') ? 'Approved' : 'Rejected';
        
        $htmlContent = "
            <h2>Document Verification Result {$statusEmoji}</h2>
            <p>Dear {$doc['full_name']},</p>
            <p>Your document (<strong>" . ucfirst($docName) . "</strong>) has been <strong>{$statusText}</strong>.</p>
            " . (!empty($note) ? "<div class='box'><strong>Admin Note:</strong><br>{$note}</div>" : "") . "
            <p>Please log in to your dashboard to see the latest updates on your policy.</p>
            <a href='" . BASE_URL . "/client/dashboard.html' class='btn'>View Dashboard</a>
        ";

        $smsContent = "InsureEase: Your {$docName} has been {$statusText}. " . (!empty($note) ? "Note: {$note}" : "");
        
        sendNotification($doc['email'], $doc['phone'] ?? '', $subject, $htmlContent, $smsContent);
    }

    jsonResponse(true, "Document marked as {$status}. Client notified.");
}

jsonResponse(false, 'Method not allowed.', [], 405);
