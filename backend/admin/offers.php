<?php
/**
 * GET/POST/PUT/DELETE /backend/admin/offers.php
 * Admin: manage insurance offers
 */
require_once __DIR__ . '/../../config/config.php';
requireAuth('admin');

$pdo    = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT * FROM insurance_offers ORDER BY created_at DESC');
    jsonResponse(true, 'Offers retrieved.', ['offers' => $stmt->fetchAll()]);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

if ($method === 'POST') {
    $name      = sanitize($input['name']         ?? '');
    $desc      = sanitize($input['description']  ?? '');
    $price     = (float)($input['base_price']    ?? 0);
    $coverage  = $input['coverage_type']         ?? '';
    $maxAge    = (int)($input['max_vehicle_age'] ?? 20);

    $errors = [];
    if (strlen($name) < 3) $errors[] = 'Name must be at least 3 characters.';
    if ($price <= 0)        $errors[] = 'Price must be positive.';
    if (!in_array($coverage, ['basic','comprehensive','all_risk'])) $errors[] = 'Invalid coverage type.';

    if (!empty($errors)) jsonResponse(false, implode(' ', $errors), [], 422);

    $stmt = $pdo->prepare(
        'INSERT INTO insurance_offers (name, description, base_price, coverage_type, max_vehicle_age)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $desc, $price, $coverage, $maxAge]);
    jsonResponse(true, 'Offer created.', ['offer_id' => $pdo->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $offerId  = (int)($input['offer_id'] ?? 0);
    $name     = sanitize($input['name']         ?? '');
    $desc     = sanitize($input['description']  ?? '');
    $price    = (float)($input['base_price']    ?? 0);
    $coverage = $input['coverage_type']         ?? '';
    $maxAge   = (int)($input['max_vehicle_age'] ?? 20);
    $isActive = (int)($input['is_active']       ?? 1);

    if ($offerId <= 0) jsonResponse(false, 'Invalid offer ID.', [], 422);

    $pdo->prepare(
        'UPDATE insurance_offers
         SET name=?, description=?, base_price=?, coverage_type=?, max_vehicle_age=?, is_active=?
         WHERE id=?'
    )->execute([$name, $desc, $price, $coverage, $maxAge, $isActive, $offerId]);
    jsonResponse(true, 'Offer updated.');
}

if ($method === 'DELETE') {
    $offerId = (int)($input['offer_id'] ?? 0);
    if ($offerId <= 0) jsonResponse(false, 'Invalid offer ID.', [], 422);
    $pdo->prepare('UPDATE insurance_offers SET is_active = 0 WHERE id = ?')->execute([$offerId]);
    jsonResponse(true, 'Offer deactivated.');
}

jsonResponse(false, 'Method not allowed.', [], 405);
