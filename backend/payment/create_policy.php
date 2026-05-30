<?php
/**
 * POST /backend/payment/create_policy.php
 * Create a policy from an approved/pending quote
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$user  = requireAuth('client');
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$quoteId = (int)($input['quote_id'] ?? 0);

if ($quoteId <= 0) {
    jsonResponse(false, 'Invalid quote ID.', [], 422);
}

$pdo = Database::getConnection();

// Verify this quote belongs to the user and is not already subscribed
$stmt = $pdo->prepare(
    'SELECT * FROM quotes WHERE id = ? AND user_id = ? LIMIT 1'
);
$stmt->execute([$quoteId, $user['id']]);
$quote = $stmt->fetch();

if (!$quote) {
    jsonResponse(false, 'Quote not found or does not belong to you.', [], 404);
}
if ($quote['status'] === 'subscribed') {
    jsonResponse(false, 'You have already created a policy for this quote.', [], 409);
}
if ($quote['status'] === 'rejected') {
    jsonResponse(false, 'This quote has been rejected and cannot be converted to a policy.', [], 403);
}

// Check no existing policy for this quote
$stmt = $pdo->prepare('SELECT id FROM policies WHERE quote_id = ? LIMIT 1');
$stmt->execute([$quoteId]);
if ($stmt->fetch()) {
    jsonResponse(false, 'A policy already exists for this quote.', [], 409);
}

// Create policy
$contractRef = generateRef('CNTR');
$startDate   = date('Y-m-d');
$endDate     = date('Y-m-d', strtotime('+1 year'));

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO policies (user_id, quote_id, contract_ref, start_date, end_date, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$user['id'], $quoteId, $contractRef, $startDate, $endDate, 'pending_payment']);
    $policyId = (int)$pdo->lastInsertId();

    // Update quote status to subscribed
    $pdo->prepare('UPDATE quotes SET status = ? WHERE id = ?')
        ->execute(['subscribed', $quoteId]);

    // Link documents if provided, otherwise auto-link orphaned docs for this user
    $docIds = $input['document_ids'] ?? [];
    if (!empty($docIds) && is_array($docIds)) {
        $placeholders = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $pdo->prepare("UPDATE documents SET policy_id = ? WHERE id IN ($placeholders) AND user_id = ?");
        $stmt->execute(array_merge([$policyId], $docIds, [$user['id']]));
    } else {
        // Fallback: Link any orphaned documents for this user
        $stmt = $pdo->prepare("UPDATE documents SET policy_id = ? WHERE user_id = ? AND policy_id IS NULL");
        $stmt->execute([$policyId, $user['id']]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    jsonResponse(false, 'Failed to create policy. Please try again.', [], 500);
}

jsonResponse(true, 'Policy created. Please complete payment.', [
    'policy_id' => $policyId,
    'contract_ref'    => $contractRef,
    'start_date'      => $startDate,
    'end_date'        => $endDate,
    'amount'          => $quote['calculated_premium'],
], 201);
