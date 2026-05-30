<?php
/**
 * GET/POST/DELETE /backend/admin/users.php
 * Admin: manage users
 */
require_once __DIR__ . '/../../config/config.php';
requireAuth('admin');

$pdo    = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT id, full_name, email, phone, role, is_active, created_at FROM users ORDER BY created_at DESC'
    );
    jsonResponse(true, 'Users retrieved.', ['users' => $stmt->fetchAll()]);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

if ($method === 'PUT') {
    // Update role or active status
    $userId   = (int)($input['user_id'] ?? 0);
    $newRole   = $input['role']      ?? null;
    $isActive  = isset($input['is_active']) ? (int)$input['is_active'] : null;

    if ($userId <= 0) jsonResponse(false, 'Invalid user ID.', [], 422);

    $updates = [];
    $params  = [];

    if ($newRole && in_array($newRole, ['admin','client'])) {
        $updates[] = 'role = ?';
        $params[]  = $newRole;
    }
    if ($isActive !== null) {
        $updates[] = 'is_active = ?';
        $params[]  = $isActive;
    }

    if (empty($updates)) jsonResponse(false, 'No valid fields to update.', [], 422);

    $params[] = $userId;
    $pdo->prepare('UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
    jsonResponse(true, 'User updated successfully.');
}

if ($method === 'DELETE') {
    $userId = (int)($input['user_id'] ?? 0);
    if ($userId <= 0) jsonResponse(false, 'Invalid user ID.', [], 422);
    $pdo->prepare('DELETE FROM users WHERE id = ? AND role != ?')->execute([$userId, 'admin']);
    jsonResponse(true, 'User deleted.');
}

jsonResponse(false, 'Method not allowed.', [], 405);
