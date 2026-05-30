<?php
/**
 * GET /backend/payment/download_contract.php
 * Generate and download a printable insurance certificate/contract
 */
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: text/html; charset=utf-8');
$user = requireAuth(); // Client or Admin

$policyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($policyId <= 0) {
    die("Invalid policy ID.");
}

$pdo = Database::getConnection();

// Fetch full policy details
$stmt = $pdo->prepare('
    SELECT p.*, 
           u.full_name, u.email,
           o.name as offer_name, o.coverage_type,
           q.vehicle_make, q.vehicle_model, q.vehicle_year, q.vehicle_value, q.vehicle_vin,
           pm.transaction_ref, pm.amount as paid_amount, pm.created_at as paid_at
    FROM policies p
    JOIN users u ON u.id = p.user_id
    JOIN quotes q ON q.id = p.quote_id
    JOIN insurance_offers o ON o.id = q.offer_id
    LEFT JOIN payments pm ON pm.policy_id = p.id AND pm.status = "completed"
    WHERE p.id = ?
');
$stmt->execute([$policyId]);
$policy = $stmt->fetch();

if (!$policy) {
    die("Policy not found.");
}

// Security: Check if owner or admin
if ($user['role'] !== 'admin' && $policy['user_id'] !== $user['id']) {
    die("Unauthorized access.");
}

// Basic Contract Template
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Insurance Certificate - <?php echo $policy['contract_ref']; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; max-width: 800px; margin: 40px auto; padding: 20px; border: 1px solid #eee; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { color: #2563eb; margin: 0; }
        .ref { font-family: monospace; font-size: 1.2rem; background: #f8fafc; padding: 5px 10px; border-radius: 4px; }
        .section { margin-bottom: 25px; }
        .section-title { font-weight: bold; text-transform: uppercase; font-size: 0.9rem; color: #64748b; border-bottom: 1px solid #e2e8f0; margin-bottom: 10px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .label { color: #64748b; font-size: 0.85rem; }
        .val { font-weight: 500; }
        .footer { margin-top: 50px; text-align: center; font-size: 0.8rem; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 20px; }
        .stamp { margin-top: 30px; text-align: right; }
        @media print {
            .no-print { display: none; }
            body { border: none; margin: 0; padding: 0; }
        }
        .btn-print { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; float: right; }
    </style>
</head>
<body>
    <button class="btn-print no-print" onclick="window.print()">Print / Save as PDF</button>
    <div class="header">
        <h1>InsureEase Platform</h1>
        <p>Official Insurance Certificate</p>
        <span class="ref"><?php echo $policy['contract_ref']; ?></span>
    </div>

    <div class="section">
        <div class="section-title">Policy Holder Information</div>
        <div class="grid">
            <div><span class="label">Full Name:</span> <div class="val"><?php echo htmlspecialchars($policy['full_name']); ?></div></div>
            <div><span class="label">Email:</span> <div class="val"><?php echo htmlspecialchars($policy['email']); ?></div></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Insurance Details</div>
        <div class="grid">
            <div><span class="label">Plan Name:</span> <div class="val"><?php echo htmlspecialchars($policy['offer_name']); ?></div></div>
            <div><span class="label">Coverage Type:</span> <div class="val" style="text-transform: capitalize;"><?php echo str_replace('_', ' ', $policy['coverage_type']); ?></div></div>
            <div><span class="label">Start Date:</span> <div class="val"><?php echo $policy['start_date']; ?></div></div>
            <div><span class="label">End Date:</span> <div class="val"><?php echo $policy['end_date']; ?></div></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Vehicle Information</div>
        <div class="grid">
            <div><span class="label">Make & Model:</span> <div class="val"><?php echo htmlspecialchars($policy['vehicle_make'] . ' ' . $policy['vehicle_model']); ?></div></div>
            <div><span class="label">Year:</span> <div class="val"><?php echo $policy['vehicle_year']; ?></div></div>
            <div><span class="label">VIN/Chassis:</span> <div class="val"><?php echo htmlspecialchars($policy['vehicle_vin'] ?: 'N/A'); ?></div></div>
            <div><span class="label">Market Value:</span> <div class="val"><?php echo number_format($policy['vehicle_value']); ?> DZD</div></div>
        </div>
    </div>

    <?php if ($policy['transaction_ref']): ?>
    <div class="section">
        <div class="section-title">Payment Confirmation</div>
        <div class="grid">
            <div><span class="label">Transaction Ref:</span> <div class="val"><?php echo $policy['transaction_ref']; ?></div></div>
            <div><span class="label">Amount Paid:</span> <div class="val"><?php echo number_format($policy['paid_amount']); ?> DZD</div></div>
            <div><span class="label">Payment Date:</span> <div class="val"><?php echo $policy['paid_at']; ?></div></div>
            <div><span class="label">Status:</span> <div class="val" style="color: green;">● Fully Paid</div></div>
        </div>
    </div>
    <?php endif; ?>

    <div class="stamp">
        <p>Digital Signature / QR Verified</p>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?php echo urlencode(BASE_URL . '/verify/' . $policy['contract_ref']); ?>" alt="QR Code">
    </div>

    <div class="footer">
        <p>This is a computer-generated document and does not require a physical signature.</p>
        <p>&copy; <?php echo date('Y'); ?> InsureEase Platform. All rights reserved.</p>
    </div>

    <script>
        // Auto-open print dialog maybe?
        // window.onload = () => window.print();
    </script>
</body>
</html>
