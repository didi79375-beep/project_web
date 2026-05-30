<?php
/**
 * POST /backend/payment/process_payment.php
 * Simulated payment processing
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$user  = requireAuth('client');
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    if (!empty($_POST)) {
        $input = $_POST;
    } else {
        // Fallback for empty or malformed input
        $input = [];
    }
}

$policyId = (int)($input['policy_id'] ?? 0);
$paymentMethod  = $input['payment_method']  ?? '';
$cardNumber     = preg_replace('/\D/', '', $input['card_number'] ?? '');
$cardHolder     = sanitize($input['card_holder'] ?? '');
$cardExpiry     = sanitize($input['card_expiry'] ?? '');
$cardCvv        = $input['card_cvv'] ?? '';

// ─── Validation ───────────────────────────────────────────
$validMethods = ['credit_card', 'debit_card', 'bank_transfer', 'paypal'];
$errors = [];

if ($policyId <= 0) $errors[] = 'Invalid policy ID.';
if (!in_array($paymentMethod, $validMethods)) $errors[] = 'Invalid payment method.';

if (in_array($paymentMethod, ['credit_card', 'debit_card'])) {
    if (strlen($cardNumber) !== 16)           $errors[] = 'Card number must be 16 digits.';
    if (strlen($cardHolder) < 3)              $errors[] = 'Card holder name is required.';
    if (!preg_match('/^\d{2}\/\d{2}$/', $cardExpiry))
                                               $errors[] = 'Invalid card expiry format (MM/YY).';
    if (strlen($cardCvv) < 3)                 $errors[] = 'CVV is required.';
}

if (!empty($errors)) {
    jsonResponse(false, implode(' ', $errors), [], 422);
}

$pdo = Database::getConnection();

// ─── Verify documents are validated for THIS POLICY ───
// We must ensure that the 4 core documents are uploaded and validated specifically for this policy
$stmt = $pdo->prepare(
    "SELECT doc_type FROM documents 
     WHERE policy_id = ? AND validation_status = 'validated' 
     AND doc_type IN ('id_card', 'driver_license', 'vehicle_registration', 'vehicle_photo')"
);
$stmt->execute([$policyId]);
$validatedDocs = $stmt->fetchAll(PDO::FETCH_COLUMN);

$required = ['id_card', 'driver_license', 'vehicle_registration', 'vehicle_photo'];
$missing = array_diff($required, $validatedDocs);

if (!empty($missing)) {
    jsonResponse(false, 'Payment cannot be processed yet. Your documents are pending administrative review or are missing.', ['missing' => array_values($missing)], 403);
}

// ─── Verify policy belongs to user ──────────────────
$stmt = $pdo->prepare(
    'SELECT s.*, q.calculated_premium, u.full_name, u.email
     FROM policies s
     JOIN quotes q ON q.id = s.quote_id
     JOIN users u ON u.id = s.user_id
     WHERE s.id = ? AND s.user_id = ? LIMIT 1'
);
$stmt->execute([$policyId, $user['id']]);
$policy = $stmt->fetch();

if (!$policy) {
    jsonResponse(false, 'Policy not found.', [], 404);
}
// For cleaner email handling
$client = [
    'full_name' => $policy['full_name'],
    'email'     => $policy['email']
];

if ($policy['status'] !== 'pending_payment') {
    jsonResponse(false, 'This policy has already been paid or is not ready for payment.', [], 409);
}

// Check for existing completed payment
$stmt = $pdo->prepare(
    'SELECT id FROM payments WHERE policy_id = ? AND status = ? LIMIT 1'
);
$stmt->execute([$policyId, 'completed']);
if ($stmt->fetch()) {
    jsonResponse(false, 'Payment already completed for this policy.', [], 409);
}

// ─── Simulate payment processing ──────────────────────────
// In production: integrate Stripe/PayPal SDK here
$transactionRef = generateRef('TXN');
$cardLast4      = $cardNumber ? substr($cardNumber, -4) : null;
$amount         = (float)$policy['calculated_premium'];

// Simulate 100% success rate for demo
$simulatedSuccess = true;

$pdo->beginTransaction();
try {
    // Re-verify policy status inside transaction to prevent double payment
    $stmtCheck = $pdo->prepare('SELECT status FROM policies WHERE id = ? FOR UPDATE');
    $stmtCheck->execute([$policyId]);
    $currStatus = $stmtCheck->fetchColumn();
    
    if ($currStatus !== 'pending_payment') {
        throw new Exception('Policy has already been paid or is no longer available for payment.');
    }

    // Insert payment record
    $stmt = $pdo->prepare(
        'INSERT INTO payments
             (policy_id, user_id, amount, payment_method, transaction_ref, status, card_last4, paid_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $status  = $simulatedSuccess ? 'completed' : 'failed';
    $paidAt  = $simulatedSuccess ? date('Y-m-d H:i:s') : null;

    $stmt->execute([
        $policyId, $user['id'], $amount,
        $paymentMethod, $transactionRef,
        $status, $cardLast4, $paidAt
    ]);

    if ($simulatedSuccess) {
        // Activate policy
        $pdo->prepare('UPDATE policies SET status = ? WHERE id = ?')
            ->execute(['active', $policyId]);
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Payment Process Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred during payment processing: ' . $e->getMessage(), [], 500);
}

if (!$simulatedSuccess) {
    jsonResponse(false, 'Payment declined. Please check your card details and try again.', [
        'transaction_ref' => $transactionRef,
        'status'          => 'failed',
    ], 402);
}

// ─── Send Payment Receipt Email ───────────────────────────
require_once __DIR__ . '/../utils/mailer.php';

try {
    if (isset($client) && $client) {
        $receiptContent = "
            <h2>Payment Successful! ✅</h2>
            <p>Dear {$client['full_name']},</p>
            <p>We've successfully received your payment. Your insurance policy is now <strong>ACTIVE</strong>.</p>
            <p>You can download your insurance certificate and contract directly from your dashboard.</p>
            
            <div class='box' style='background: #f0fdf4; border-color: #bbf7d0;'>
                <h3 style='margin-top:0; color: #166534;'>Transaction Details</h3>
                <table style='width: 100%; text-align: left; margin-bottom: 0;'>
                    <tr><td style='padding: 4px 0; color: #166534;'><strong>Transaction Ref:</strong></td><td style='padding: 4px 0; color: #15803d;'>{$transactionRef}</td></tr>
                    <tr><td style='padding: 4px 0; color: #166534;'><strong>Amount Paid:</strong></td><td style='padding: 4px 0; color: #15803d;'><strong>" . number_format($amount, 2) . " DZD</strong></td></tr>
                    <tr><td style='padding: 4px 0; color: #166534;'><strong>Payment Method:</strong></td><td style='padding: 4px 0; color: #15803d; text-transform: capitalize;'>" . str_replace('_', ' ', $paymentMethod) . "</td></tr>
                    <tr><td style='padding: 4px 0; color: #166534;'><strong>Date:</strong></td><td style='padding: 4px 0; color: #15803d;'>{$paidAt}</td></tr>
                </table>
            </div>

            <p>You can download your contract and manage your policy document from your dashboard.</p>
            <a href='" . BASE_URL . "/client/dashboard.html' class='btn'>Go to Dashboard</a>
        ";
        sendPlatformEmail($client['email'], "Payment Receipt - {$transactionRef}", $receiptContent);
    }
} catch (Exception $e) {
    error_log("Receipt Email Error (Payment success was processed): " . $e->getMessage());
}

jsonResponse(true, 'Payment successful! Your insurance policy is now active.', [
    'transaction_ref'  => $transactionRef,
    'amount'           => $amount,
    'payment_method'   => $paymentMethod,
    'policy_status' => 'active',
    'paid_at'          => $paidAt,
]);

