<?php
// ============================================================
//  paymongo_webhook.php
//  Receives real-time payment event POSTs from PayMongo.
//  Register this URL in your PayMongo dashboard:
//    Developers → Webhooks → Add Endpoint
//    URL: https://yourdomain.com/resort_2_0/paymongo_webhook.php
//    Events to listen: payment.paid, payment.failed, link.payment.paid
// ============================================================

require 'db.php';
require 'paymongo_config.php';

// ------------------------------------------------------------------
//  1. Only accept POST requests
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// ------------------------------------------------------------------
//  2. Read raw payload
// ------------------------------------------------------------------
$raw_payload = file_get_contents('php://input');
$payload     = json_decode($raw_payload, true);

if (empty($payload)) {
    http_response_code(400);
    exit('Bad Request: empty or invalid JSON');
}

// ------------------------------------------------------------------
//  3. Verify webhook signature (HMAC-SHA256)
//     Set your webhook secret key below — get it from:
//     PayMongo Dashboard → Developers → Webhooks → (your webhook) → Secret Key
//     Leave empty to skip verification (not recommended for production)
// ------------------------------------------------------------------
define('PAYMONGO_WEBHOOK_SECRET', 'whsk_evf88QAmGs8tGyNvPYcsQvYS');

if (!empty(PAYMONGO_WEBHOOK_SECRET)) {
    $signature_header = $_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? '';

    if (empty($signature_header)) {
        http_response_code(401);
        exit('Unauthorized: missing signature');
    }

    // Signature header format: "t=<timestamp>,te=<test_hmac>,li=<live_hmac>"
    $parts = [];
    foreach (explode(',', $signature_header) as $part) {
        [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
        $parts[$k] = $v;
    }

    $timestamp     = $parts['t']  ?? '';
    $hmac_from_pm  = $parts['te'] ?? $parts['li'] ?? ''; // 'te' for test, 'li' for live

    // Recreate signed payload string
    $signed_payload = $timestamp . '.' . $raw_payload;
    $computed_hmac  = hash_hmac('sha256', $signed_payload, PAYMONGO_WEBHOOK_SECRET);

    if (!hash_equals($computed_hmac, $hmac_from_pm)) {
        http_response_code(401);
        exit('Unauthorized: signature mismatch');
    }

    // Reject replays older than 5 minutes
    if (abs(time() - (int)$timestamp) > 300) {
        http_response_code(400);
        exit('Bad Request: stale timestamp');
    }
}

// ------------------------------------------------------------------
//  4. Parse event type
// ------------------------------------------------------------------
$event_type = $payload['data']['attributes']['type'] ?? '';
$event_data = $payload['data']['attributes']['data'] ?? [];

// Log all incoming webhooks for debugging
$log_entry = date('Y-m-d H:i:s') . " | Event: $event_type | Payload: " . $raw_payload . "\n";
file_put_contents(__DIR__ . '/paymongo_webhook.log', $log_entry, FILE_APPEND | LOCK_EX);

// ------------------------------------------------------------------
//  5. Handle events
// ------------------------------------------------------------------
try {
    switch ($event_type) {

        // ---- Checkout Session payment succeeded ----
        case 'checkout_session.payment.paid':
            $session_id  = $event_data['id'] ?? '';
            $payment_id  = $event_data['attributes']['payments'][0]['id'] ?? '';
            $metadata    = $event_data['attributes']['metadata'] ?? [];
            $res_ids_str = $metadata['res_ids'] ?? '';

            if (!empty($res_ids_str)) {
                $res_ids = array_filter(explode(',', preg_replace('/[^0-9,]/', '', $res_ids_str)));
                update_reservations_by_ids($res_ids, $payment_id, $pdo);
            } elseif (!empty($session_id)) {
                update_reservations_by_link($session_id, $payment_id, $pdo);
            }
            break;

        // ---- Payment Link was paid (fallback) ----
        case 'link.payment.paid':
            handle_link_paid($event_data, $pdo);
            break;

        // ---- A direct payment succeeded ----
        case 'payment.paid':
            handle_payment_paid($event_data, $pdo);
            break;

        // ---- A payment failed ----
        case 'payment.failed':
            handle_payment_failed($event_data, $pdo);
            break;

        default:
            // Unhandled event — acknowledge and ignore
            http_response_code(200);
            exit('OK: unhandled event type ' . $event_type);
    }

} catch (Exception $e) {
    error_log("PayMongo Webhook Error: " . $e->getMessage());
    http_response_code(500);
    exit('Internal Server Error');
}

http_response_code(200);
echo 'OK';
exit();


// ==================================================================
//  Handler: link.payment.paid
//  Fired when a customer pays via a PayMongo Payment Link
// ==================================================================
function handle_link_paid(array $data, PDO $pdo): void
{
    // The link ID is nested in the payment's metadata or in the event object
    // PayMongo sends the payment object; the link reference is in attributes.source
    $link_id      = $data['attributes']['source']['id']   ?? '';
    $link_type    = $data['attributes']['source']['type'] ?? '';
    $amount_cents = (int)($data['attributes']['amount']   ?? 0);
    $pm_status    = strtolower($data['attributes']['status'] ?? '');
    $payment_id   = $data['id'] ?? '';

    if ($pm_status !== 'paid' || empty($link_id)) {
        return;
    }

    // Find reservations linked to this PayMongo link ID
    update_reservations_by_link($link_id, $payment_id, $pdo);
}


// ==================================================================
//  Handler: payment.paid
//  Fired for direct Payment Intent flow
// ==================================================================
function handle_payment_paid(array $data, PDO $pdo): void
{
    $payment_id   = $data['id'] ?? '';
    $pm_status    = strtolower($data['attributes']['status'] ?? '');
    $metadata     = $data['attributes']['metadata']         ?? [];
    $res_ids_str  = $metadata['res_ids'] ?? '';

    if ($pm_status !== 'paid') {
        return;
    }

    if (!empty($res_ids_str)) {
        // Update by res_ids stored in metadata
        $res_ids = array_filter(explode(',', preg_replace('/[^0-9,]/', '', $res_ids_str)));
        update_reservations_by_ids($res_ids, $payment_id, $pdo);
    } else {
        // Try to match via payment intent ID
        $pi_id = $data['attributes']['payment_intent_id'] ?? '';
        if (!empty($pi_id)) {
            update_reservations_by_intent($pi_id, $payment_id, $pdo);
        }
    }
}


// ==================================================================
//  Handler: payment.failed
// ==================================================================
function handle_payment_failed(array $data, PDO $pdo): void
{
    $metadata    = $data['attributes']['metadata'] ?? [];
    $res_ids_str = $metadata['res_ids'] ?? '';
    $link_id     = $data['attributes']['source']['id'] ?? '';

    if (!empty($res_ids_str)) {
        $res_ids = array_filter(explode(',', preg_replace('/[^0-9,]/', '', $res_ids_str)));
        foreach ($res_ids as $rid) {
            $pdo->prepare("
                UPDATE payments
                SET payment_status = 'Failed'
                WHERE res_id = ? AND payment_status = 'Pending'
            ")->execute([(int)$rid]);
        }
    } elseif (!empty($link_id)) {
        $pdo->prepare("
            UPDATE payments
            SET payment_status = 'Failed'
            WHERE paymongo_link_id = ? AND payment_status = 'Pending'
        ")->execute([$link_id]);
    }
}


// ==================================================================
//  DB Helpers
// ==================================================================

function update_reservations_by_link(string $link_id, string $payment_id, PDO $pdo): void
{
    // Find all payments rows tied to this link
    $stmt = $pdo->prepare("SELECT res_id FROM payments WHERE paymongo_link_id = ?");
    $stmt->execute([$link_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($rows)) {
        error_log("PayMongo Webhook: no reservations found for link_id=$link_id");
        return;
    }

    update_reservations_by_ids($rows, $payment_id, $pdo);
}

function update_reservations_by_intent(string $pi_id, string $payment_id, PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT res_id FROM payments WHERE paymongo_intent_id = ?");
    $stmt->execute([$pi_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($rows)) {
        update_reservations_by_ids($rows, $payment_id, $pdo);
    }
}

function update_reservations_by_ids(array $res_ids, string $payment_id, PDO $pdo): void
{
    if (empty($res_ids)) {
        return;
    }

    $pdo->beginTransaction();

    try {
        foreach ($res_ids as $rid) {
            $rid = (int)$rid;

            // Approve the reservation
            $pdo->prepare("
                UPDATE reservations
                SET reservation_status = 'Approved'
                WHERE res_id = ? AND reservation_status = 'Pending'
            ")->execute([$rid]);

            // Mark payment as Paid
            $pdo->prepare("
                UPDATE payments
                SET payment_status    = 'Paid',
                    payment_method    = 'PayMongo',
                    approval_required = 0,
                    paymongo_payment_id = ?,
                    transaction_date  = NOW()
                WHERE res_id = ?
            ")->execute([$payment_id, $rid]);
        }

        $pdo->commit();

        error_log("PayMongo Webhook: successfully paid & approved res_ids=" . implode(',', $res_ids));

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("PayMongo Webhook DB Error: " . $e->getMessage());
        throw $e;
    }
}
?>
