<?php
/**
 * GET /backend/quote/get_offers.php
 * Return all active insurance offers (public endpoint)
 */
require_once __DIR__ . '/../../config/config.php';

$pdo  = Database::getConnection();
$stmt = $pdo->prepare('SELECT * FROM insurance_offers WHERE is_active = 1 ORDER BY base_price ASC');
$stmt->execute();
$offers = $stmt->fetchAll();

jsonResponse(true, 'Offers retrieved.', ['offers' => $offers]);
