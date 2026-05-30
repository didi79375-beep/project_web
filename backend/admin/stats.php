<?php
/**
 * GET /backend/admin/stats.php
 * Admin: dashboard statistics
 */
require_once __DIR__ . '/../../config/config.php';
requireAuth('admin');

$pdo = Database::getConnection();

$stats = [];

$stats['total_users']         = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$stats['total_quotes']        = $pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn();
$stats['total_policies'] = $pdo->query("SELECT COUNT(*) FROM policies WHERE status='active'")->fetchColumn();
$stats['total_revenue']       = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed'")->fetchColumn();
$stats['pending_documents']   = $pdo->query("SELECT COUNT(*) FROM documents WHERE validation_status='pending'")->fetchColumn();
$stats['pending_payments']    = $pdo->query("SELECT COUNT(*) FROM policies WHERE status='pending_payment'")->fetchColumn();

// Monthly revenue last 6 months
$monthly = $pdo->query(
    "SELECT DATE_FORMAT(paid_at,'%Y-%m') AS month, SUM(amount) AS revenue
     FROM payments
     WHERE status='completed' AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month ORDER BY month ASC"
)->fetchAll();
$stats['monthly_revenue'] = $monthly;

jsonResponse(true, 'Statistics retrieved.', ['stats' => $stats]);
