<?php
/**
 * POST /backend/quote/create_quote.php
 * Create a new insurance quote with premium calculation
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$user = requireAuth('client');

// ─── Parse input ──────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$offerId       = (int)($input['offer_id']          ?? 0);
$vehicleMake   = sanitize($input['vehicle_make']   ?? '');
$vehicleModel  = sanitize($input['vehicle_model']  ?? '');
$vehicleYear   = (int)($input['vehicle_year']      ?? 0);
$vehicleValue  = (float)($input['vehicle_value']   ?? 0);
$vehicleVin    = sanitize($input['vehicle_vin']     ?? '');
$driverAge     = (int)($input['driver_age']        ?? 0);
$driverLicense = sanitize($input['driver_license'] ?? '');
$driverExp     = (int)($input['driver_experience'] ?? 1);
$coverageType  = $input['coverage_type']           ?? '';

// ─── Validation ───────────────────────────────────────────
$errors = [];
$currentYear = (int)date('Y');

if ($offerId <= 0)                              $errors[] = 'Invalid offer selected.';
if (strlen($vehicleMake) < 2)                  $errors[] = 'Vehicle make is required.';
if (strlen($vehicleModel) < 1)                 $errors[] = 'Vehicle model is required.';
if ($vehicleYear < 1980 || $vehicleYear > $currentYear) $errors[] = "Vehicle year must be between 1980–{$currentYear}.";
if ($vehicleValue <= 0)                        $errors[] = 'Vehicle value must be positive.';
if ($driverAge < 18 || $driverAge > 80)        $errors[] = 'Driver age must be between 18 and 80.';
if (strlen($driverLicense) < 3)                $errors[] = 'Driver license number is required.';
if ($driverExp < 0 || $driverExp > 60)         $errors[] = 'Driver experience must be between 0 and 60 years.';
if (!in_array($coverageType, ['basic','comprehensive','all_risk'])) {
    $errors[] = 'Invalid coverage type.';
}

if (!empty($errors)) {
    jsonResponse(false, implode(' ', $errors), [], 422);
}

// ─── Fetch offer ──────────────────────────────────────────
$pdo  = Database::getConnection();
$stmt = $pdo->prepare('SELECT * FROM insurance_offers WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$offerId]);
$offer = $stmt->fetch();

if (!$offer) {
    jsonResponse(false, 'Selected offer not found or inactive.', [], 404);
}

// ─── Premium Calculation Algorithm ────────────────────────
/**
 * FORMULA:
 *   premium = base_price × age_factor × year_factor × value_factor × coverage_multiplier
 *
 *   age_factor:
 *     < 25              → 1.30  (high risk — young driver)
 *     25 – 60           → 1.00  (standard)
 *     > 60              → 1.15  (moderate risk — senior driver)
 *
 *   year_factor (vehicle age):
 *     > 15 years old    → 1.25  (older vehicles = higher risk)
 *     6–15 years old    → 1.10
 *     ≤ 5 years old     → 1.00  (modern vehicles)
 *
 *   value_factor:
 *     vehicle_value / 100000  (normalization coefficient)
 *     Capped between 0.5 and 5.0
 *
 *   coverage_multiplier:
 *     basic          → 1.00
 *     comprehensive  → 1.40
 *     all_risk       → 1.80
 *
 *   experience_discount:
 *     ≥ 10 years experience → 5% discount
 */

$basePrice  = (float)$offer['base_price'];
$vehicleAge = $currentYear - $vehicleYear;

// Age factor
if ($driverAge < 25)       $ageFactor = 1.30;
elseif ($driverAge <= 60)  $ageFactor = 1.00;
else                       $ageFactor = 1.15;

// Vehicle year factor
if ($vehicleAge > 15)      $yearFactor = 1.25;
elseif ($vehicleAge > 5)   $yearFactor = 1.10;
else                       $yearFactor = 1.00;

// Value factor (normalized, capped)
$valueFactor = max(0.5, min(5.0, $vehicleValue / 100000));

// Coverage multiplier
$coverageMultipliers = [
    'basic'         => 1.00,
    'comprehensive' => 1.40,
    'all_risk'      => 1.80,
];
$coverageMult = $coverageMultipliers[$coverageType];

// Experience discount
$expDiscount = ($driverExp >= 10) ? 0.95 : 1.00;

$premium = round($basePrice * $ageFactor * $yearFactor * $valueFactor * $coverageMult * $expDiscount, 2);

// ─── Save quote ───────────────────────────────────────────
$stmt = $pdo->prepare(
    'INSERT INTO quotes
        (user_id, offer_id, vehicle_make, vehicle_model, vehicle_year, vehicle_value,
         vehicle_vin, driver_age, driver_license, driver_experience,
         coverage_type, calculated_premium, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user['id'], $offerId, $vehicleMake, $vehicleModel,
    $vehicleYear, $vehicleValue, $vehicleVin,
    $driverAge, $driverLicense, $driverExp,
    $coverageType, $premium, 'pending'
]);
$quoteId = (int)$pdo->lastInsertId();

// ─── Send Quote Email ─────────────────────────────────────
require_once __DIR__ . '/../utils/mailer.php';

// Fetch user email
$stmtUser = $pdo->prepare('SELECT email, full_name FROM users WHERE id = ?');
$stmtUser->execute([$user['id']]);
$client = $stmtUser->fetch();

if ($client) {
    $quoteContent = "
        <h2>Your Quote Request (#{$quoteId}) is Ready! 📄</h2>
        <p>Hi {$client['full_name']},</p>
        <p>Thank you for requesting an insurance quote. We have calculated your estimated premium based on the details you provided.</p>
        
        <div class='box'>
            <h3>Vehicle Details</h3>
            <strong>Make & Model:</strong> {$vehicleMake} {$vehicleModel} ({$vehicleYear})<br>
            <strong>Declared Value:</strong> " . number_format($vehicleValue, 2) . " DZD<br>
            <strong>Coverage Type:</strong> " . ucfirst(str_replace('_', ' ', $coverageType)) . "
        </div>

        <div class='box' style='background: #e0f2fe; border-color: #bae6fd;'>
            <h3 style='margin-top:0; color: #0284c7;'>Estimated Annual Premium</h3>
            <p style='font-size: 24px; font-weight: bold; color: #0369a1; margin: 10px 0;'>
                " . number_format($premium, 2) . " DZD
            </p>
        </div>

        <p>If you're happy with this quote, you can proceed to subscribe directly from your client dashboard.</p>
        <a href='" . BASE_URL . "/client/dashboard.html' class='btn'>View in Dashboard</a>
    ";
    sendPlatformEmail($client['email'], "Your Insurance Quote #{$quoteId}", $quoteContent);
}

jsonResponse(true, 'Quote created successfully.', [
    'quote_id'          => $quoteId,
    'calculated_premium'=> $premium,
    'breakdown' => [
        'base_price'          => $basePrice,
        'age_factor'          => $ageFactor,
        'year_factor'         => $yearFactor,
        'value_factor'        => round($valueFactor, 3),
        'coverage_multiplier' => $coverageMult,
        'experience_discount' => $expDiscount,
    ],
], 201);
