<?php
// ============================================================
//  PayMongo Configuration
//  Test mode — swap keys for live keys when going to production
// ============================================================

define('PAYMONGO_SECRET_KEY', 'sk_live_4pJDaiRr4JqrkZC882mCPMLz');
define('PAYMONGO_BASE_URL',   'https://api.paymongo.com/v1');

$httpProtocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$basePath = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
$basePath = $basePath === '/' ? '' : $basePath;

define('SITE_BASE_URL', $httpProtocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath);

// ------------------------------------------------------------------
//  Low-level cURL helper
// ------------------------------------------------------------------
function paymongo_request(string $method, string $endpoint, array $payload = []): array
{
    $url  = PAYMONGO_BASE_URL . $endpoint;
    $auth = base64_encode(PAYMONGO_SECRET_KEY . ':');

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . $auth,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
    ]);

    if (!empty($payload)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($response, true);

    if ($decoded === null) {
        return ['error' => ['message' => 'Invalid JSON response from PayMongo', 'code' => $httpCode]];
    }

    return $decoded;
}

// ------------------------------------------------------------------
//  Create a PayMongo Payment Intent
//  $amount_php  — amount in Philippine Peso (e.g. 1500.00)
//  $description — human-readable description shown on checkout
//  $res_ids     — comma-separated reservation IDs (stored as metadata)
// ------------------------------------------------------------------
function paymongo_create_payment_intent(float $amount_php, string $description, string $res_ids): array
{
    // PayMongo amount is in centavos (integer)
    $amount_centavos = (int) round($amount_php * 100);

    $payload = [
        'data' => [
            'attributes' => [
                'amount'                  => $amount_centavos,
                'payment_method_allowed'  => ['card', 'gcash', 'maya', 'grab_pay', 'paymaya'],
                'payment_method_options'  => ['card' => ['request_three_d_secure' => 'any']],
                'currency'                => 'PHP',
                'capture_type'            => 'automatic',
                'description'             => $description,
                'statement_descriptor'    => "Nanas Place Resort",
                'metadata'                => ['res_ids' => $res_ids],
            ],
        ],
    ];

    return paymongo_request('POST', '/payment_intents', $payload);
}

// ------------------------------------------------------------------
//  Retrieve a Payment Intent by ID
// ------------------------------------------------------------------
function paymongo_get_payment_intent(string $pi_id): array
{
    return paymongo_request('GET', '/payment_intents/' . $pi_id);
}

// ------------------------------------------------------------------
//  Create a Payment Method (for card attach flow — not used in
//  the redirect/hosted flow but kept for completeness)
// ------------------------------------------------------------------
function paymongo_create_payment_method(array $billing, string $type = 'card'): array
{
    $payload = [
        'data' => [
            'attributes' => [
                'type'    => $type,
                'billing' => $billing,
            ],
        ],
    ];
    return paymongo_request('POST', '/payment_methods', $payload);
}

// ------------------------------------------------------------------
//  Attach a Payment Method to a Payment Intent (redirect-based)
//  Returns the next_action URL for 3DS / GCash / Maya redirect
// ------------------------------------------------------------------
function paymongo_attach_payment_method(
    string $pi_id,
    string $pm_id,
    string $return_url
): array {
    $payload = [
        'data' => [
            'attributes' => [
                'payment_method' => $pm_id,
                'return_url'     => $return_url,
            ],
        ],
    ];
    return paymongo_request('POST', '/payment_intents/' . $pi_id . '/attach', $payload);
}

// ------------------------------------------------------------------
//  Create a PayMongo Checkout Session (supports return_url)
//  This replaces the Payment Link approach so customers are
//  redirected back to our site after payment.
// ------------------------------------------------------------------
function paymongo_create_checkout_session(float $amount_php, string $description, string $res_ids, string $return_url): array
{
    $amount_centavos = (int) round($amount_php * 100);

    $payload = [
        'data' => [
            'attributes' => [
                'billing'              => ['name' => 'Guest'],
                'send_email_receipt'   => false,
                'show_description'     => true,
                'show_line_items'      => true,
                'cancel_url'           => SITE_BASE_URL . '/paymongo_return.php?reservations=' . urlencode($res_ids) . '&status=cancelled',
                'success_url'          => $return_url,
                'description'          => $description,
                'line_items'           => [
                    [
                        'currency'  => 'PHP',
                        'amount'    => $amount_centavos,
                        'name'      => "Nana's Place Resort Reservation",
                        'quantity'  => 1,
                    ]
                ],
                'payment_method_types' => ['card', 'gcash', 'paymaya', 'grab_pay', 'qrph'],
                'metadata'             => ['res_ids' => $res_ids],
                'reference_number'     => 'RES-' . $res_ids,
            ],
        ],
    ];

    return paymongo_request('POST', '/checkout_sessions', $payload);
}

// ------------------------------------------------------------------
//  Retrieve a Checkout Session by ID
// ------------------------------------------------------------------
function paymongo_get_checkout_session(string $session_id): array
{
    return paymongo_request('GET', '/checkout_sessions/' . $session_id);
}

// ------------------------------------------------------------------
//  Create a PayMongo Link (kept as fallback)
// ------------------------------------------------------------------
function paymongo_create_link(float $amount_php, string $description, string $res_ids): array
{
    $amount_centavos = (int) round($amount_php * 100);

    $payload = [
        'data' => [
            'attributes' => [
                'amount'      => $amount_centavos,
                'description' => $description,
                'remarks'     => 'Reservation IDs: ' . $res_ids,
            ],
        ],
    ];

    return paymongo_request('POST', '/links', $payload);
}

// ------------------------------------------------------------------
//  Retrieve a PayMongo Link by reference number
// ------------------------------------------------------------------
function paymongo_get_link_by_reference(string $reference_number): array
{
    return paymongo_request('GET', '/links?reference_number=' . urlencode($reference_number));
}

// ------------------------------------------------------------------
//  Retrieve a PayMongo Link by ID
// ------------------------------------------------------------------
function paymongo_get_link(string $link_id): array
{
    return paymongo_request('GET', '/links/' . $link_id);
}
?>
