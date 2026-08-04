<?php
// ============================================================
//  paymongo_checkout.php
//  Called by process_booking_new.php after saving the booking.
//  Creates a PayMongo Payment Link and redirects the customer.
// ============================================================
session_start();
require 'db.php';
require 'paymongo_config.php';

// ------------------------------------------------------------------
//  1. Guard: must be a logged-in customer coming from booking flow
// ------------------------------------------------------------------
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php?msg=Please login to continue");
    exit();
}

// Reservation IDs are passed as a comma-separated query string
// e.g. paymongo_checkout.php?reservations=12,13
$reservations_raw = $_GET['reservations'] ?? '';
if (empty($reservations_raw)) {
    header("Location: booking_form_new.php?error=missing_reservations");
    exit();
}

// Sanitise: only allow digits and commas
$reservations_raw = preg_replace('/[^0-9,]/', '', $reservations_raw);
$res_ids_arr      = array_filter(explode(',', $reservations_raw));

if (empty($res_ids_arr)) {
    header("Location: booking_form_new.php?error=invalid_reservations");
    exit();
}

// ------------------------------------------------------------------
//  2. Load reservation details from DB to build amount + description
// ------------------------------------------------------------------
try {
    $placeholders = implode(',', array_fill(0, count($res_ids_arr), '?'));

    $stmt = $pdo->prepare("
        SELECT r.res_id, r.total_cost, r.check_in, r.check_out,
               a.room_type, c.fullname, c.email
        FROM   reservations r
        JOIN   accommodations a ON r.room_id = a.room_id
        JOIN   customers      c ON r.customer_id = c.customer_id
        WHERE  r.res_id IN ($placeholders)
          AND  r.customer_id = ?
    ");
    $stmt->execute(array_merge($res_ids_arr, [$_SESSION['customer_id']]));
    $reservations = $stmt->fetchAll();

    if (empty($reservations)) {
        header("Location: booking_form_new.php?error=reservations_not_found");
        exit();
    }

} catch (PDOException $e) {
    error_log("PayMongo Checkout DB Error: " . $e->getMessage());
    header("Location: booking_form_new.php?error=db_error");
    exit();
}

// ------------------------------------------------------------------
//  3. Calculate grand total and build description
// ------------------------------------------------------------------
$grand_total  = 0;
$room_names   = [];
$first_res    = $reservations[0];

foreach ($reservations as $res) {
    $grand_total += (float) $res['total_cost'];
    $room_names[] = $res['room_type'];
}

$check_in_fmt  = date('M d, Y', strtotime($first_res['check_in']));
$check_out_fmt = date('M d, Y', strtotime($first_res['check_out']));
$res_ids_str   = implode(',', $res_ids_arr);

$description = "Nana's Place Resort – " . implode(' & ', $room_names)
             . " | " . $check_in_fmt . " to " . $check_out_fmt
             . " | Ref: " . $res_ids_str;

// ------------------------------------------------------------------
//  4. Create a PayMongo Checkout Session (supports return_url)
// ------------------------------------------------------------------
$return_url = SITE_BASE_URL . '/paymongo_return.php?reservations=' . urlencode($res_ids_str);

$session_response = paymongo_create_checkout_session($grand_total, $description, $res_ids_str, $return_url);

if (isset($session_response['errors']) || !isset($session_response['data']['attributes']['checkout_url'])) {
    $error_msg = $session_response['errors'][0]['detail']
              ?? ($session_response['error']['message'] ?? 'Unknown PayMongo error');
    error_log("PayMongo Checkout Error: " . $error_msg . " | Response: " . json_encode($session_response));
    header("Location: booking_form_new.php?error=payment_error&msg=" . urlencode($error_msg));
    exit();
}

$session_id   = $session_response['data']['id'];
$checkout_url = $session_response['data']['attributes']['checkout_url'];
$ref_number   = $session_response['data']['attributes']['reference_number'] ?? $session_id;

// ------------------------------------------------------------------
//  5. Save the session ID against every reservation in DB
// ------------------------------------------------------------------
try {
    $stmt = $pdo->prepare("
        UPDATE payments
        SET    paymongo_link_id       = ?,
               paymongo_reference     = ?,
               payment_status         = 'Pending'
        WHERE  res_id = ?
    ");

    foreach ($res_ids_arr as $rid) {
        $stmt->execute([$session_id, $ref_number, (int)$rid]);
    }

    $_SESSION['paymongo_link_id']   = $session_id;
    $_SESSION['paymongo_res_ids']   = $res_ids_str;
    $_SESSION['paymongo_reference'] = $ref_number;

} catch (PDOException $e) {
    error_log("PayMongo: could not save session_id to DB: " . $e->getMessage());
}

// ------------------------------------------------------------------
//  6. Redirect customer to PayMongo hosted checkout
// ------------------------------------------------------------------
header("Location: " . $checkout_url);
exit();
?>
