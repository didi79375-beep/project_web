<?php
/**
 * GET /backend/payment/get_policies.php
 * Get all policies for the current client
 */
require_once __DIR__ . '/../../config/config.php';

$user = requireAuth();
$pdo  = Database::getConnection();

$isAdminView = (isset($user['role']) && $user['role'] === 'admin' && isset($_GET['admin']) && $_GET['admin'] == 1);

try {
    if ($isAdminView) {
        $stmt = $pdo->prepare(
            'SELECT s.id, s.contract_ref, s.start_date, s.end_date, s.status, s.user_id, s.quote_id, s.created_at,
                    u.full_name, u.email,
                    q.vehicle_make, q.vehicle_model, q.vehicle_year,
                    q.calculated_premium, q.coverage_type,
                    o.name AS offer_name,
                    p.status AS payment_status, p.transaction_ref, p.paid_at
             FROM policies s
             JOIN users u ON u.id = s.user_id
             JOIN quotes q ON q.id = s.quote_id
             JOIN insurance_offers o ON o.id = q.offer_id
             LEFT JOIN payments p ON p.policy_id = s.id
             ORDER BY s.created_at DESC'
        );
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            'SELECT s.id, s.contract_ref, s.start_date, s.end_date, s.status, s.user_id, s.quote_id, s.created_at,
                    q.vehicle_make, q.vehicle_model, q.vehicle_year,
                    q.calculated_premium, q.coverage_type,
                    o.name AS offer_name,
                    p.status AS payment_status, p.transaction_ref, p.paid_at
             FROM policies s
             JOIN quotes q ON q.id = s.quote_id
             JOIN insurance_offers o ON o.id = q.offer_id
             LEFT JOIN payments p ON p.policy_id = s.id
             WHERE s.user_id = ?
             ORDER BY s.created_at DESC'
        );
        $stmt->execute([$user['id']]);
    }
    $policies = $stmt->fetchAll();
    jsonResponse(true, 'Policies retrieved.', ['policies' => $policies]);
} catch (Exception $e) {
    error_log("get_policies.php error: " . $e->getMessage());
    jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
}

