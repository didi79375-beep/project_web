<?php
/**
 * GET /backend/quote/get_quotes.php
 * Fetch all quotes for the authenticated client
 */
require_once __DIR__ . '/../../config/config.php';

$user = requireAuth('client');
$pdo  = Database::getConnection();

$stmt = $pdo->prepare(
    'SELECT q.*, o.name AS offer_name, o.coverage_type AS offer_coverage
     FROM quotes q
     JOIN insurance_offers o ON o.id = q.offer_id
     WHERE q.user_id = ?
     ORDER BY q.created_at DESC'
);
$stmt->execute([$user['id']]);
$quotes = $stmt->fetchAll();

jsonResponse(true, 'Quotes retrieved.', ['quotes' => $quotes]);
