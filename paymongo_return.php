<?php
// ============================================================
//  paymongo_return.php
//  Landing page after the customer completes (or cancels) payment
//  on the PayMongo hosted checkout.
//  Polls the PayMongo Link status and updates the DB accordingly.
// ============================================================
session_start();
require 'db.php';
require 'paymongo_config.php';

// ------------------------------------------------------------------
//  1. Guard: must be a logged-in customer
// ------------------------------------------------------------------
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php?msg=Please login to continue");
    exit();
}

// ------------------------------------------------------------------
//  2. Identify the reservation IDs
//     Prefer query-string; fall back to session
// ------------------------------------------------------------------
$reservations_raw = $_GET['reservations'] ?? ($_SESSION['paymongo_res_ids'] ?? '');
$reservations_raw = preg_replace('/[^0-9,]/', '', $reservations_raw);
$res_ids_arr      = array_filter(explode(',', $reservations_raw));

if (empty($res_ids_arr)) {
    header("Location: index.php");
    exit();
}

$res_ids_str = implode(',', $res_ids_arr);

// ------------------------------------------------------------------
//  3. Load reservations + payment row from DB
// ------------------------------------------------------------------
$reservations = [];
$link_id      = '';
$ref_number   = '';
$grand_total  = 0;

try {
    $placeholders = implode(',', array_fill(0, count($res_ids_arr), '?'));

    $stmt = $pdo->prepare("
        SELECT r.res_id, r.total_cost, r.check_in, r.check_out,
               r.reservation_status, r.payment_method,
               a.room_type,
               c.fullname, c.email,
               p.paymongo_link_id, p.paymongo_reference, p.payment_status
        FROM   reservations r
        JOIN   accommodations a ON r.room_id   = a.room_id
        JOIN   customers      c ON r.customer_id = c.customer_id
        LEFT JOIN payments    p ON p.res_id    = r.res_id
        WHERE  r.res_id IN ($placeholders)
          AND  r.customer_id = ?
        ORDER  BY r.res_id ASC
    ");
    $stmt->execute(array_merge($res_ids_arr, [$_SESSION['customer_id']]));
    $reservations = $stmt->fetchAll();

    if (empty($reservations)) {
        header("Location: index.php");
        exit();
    }

    foreach ($reservations as $res) {
        $grand_total += (float) $res['total_cost'];
    }

    // Grab link identifiers from DB or session fallback
    $link_id    = $reservations[0]['paymongo_link_id']   ?? ($_SESSION['paymongo_link_id']   ?? '');
    $ref_number = $reservations[0]['paymongo_reference'] ?? ($_SESSION['paymongo_reference'] ?? '');

} catch (PDOException $e) {
    error_log("PayMongo Return DB Error: " . $e->getMessage());
}

// ------------------------------------------------------------------
//  4. Poll PayMongo for current checkout session status
// ------------------------------------------------------------------
$payment_status = 'pending';
$paymongo_paid  = false;

if (!empty($link_id)) {
    $session_data = paymongo_get_checkout_session($link_id);

    if (isset($session_data['data']['attributes']['payment_intent']['attributes']['status'])) {
        $pm_status = strtolower($session_data['data']['attributes']['payment_intent']['attributes']['status']);
        if ($pm_status === 'succeeded') {
            $paymongo_paid  = true;
            $payment_status = 'paid';
        }
    } elseif (isset($session_data['data']['attributes']['status'])) {
        $pm_status = strtolower($session_data['data']['attributes']['status']);
        if (in_array($pm_status, ['paid', 'completed'])) {
            $paymongo_paid  = true;
            $payment_status = 'paid';
        } elseif ($pm_status === 'expired') {
            $payment_status = 'cancelled';
        }
    }

    // Also check via URL status param (PayMongo passes ?status=cancelled on cancel)
    if (isset($_GET['status']) && $_GET['status'] === 'cancelled') {
        $payment_status = 'cancelled';
        $paymongo_paid  = false;
    }
}

// ------------------------------------------------------------------
//  5. If paid, update DB (in case webhook hasn't fired yet)
// ------------------------------------------------------------------
if ($paymongo_paid) {
    try {
        $pdo->beginTransaction();

        foreach ($res_ids_arr as $rid) {
            // Update reservation to Approved
            $pdo->prepare("
                UPDATE reservations
                SET reservation_status = 'Approved'
                WHERE res_id = ? AND reservation_status = 'Pending'
            ")->execute([(int)$rid]);

            // Update payment to Paid
            $pdo->prepare("
                UPDATE payments
                SET payment_status = 'Paid',
                    payment_method = 'PayMongo',
                    approval_required = 0
                WHERE res_id = ?
            ")->execute([(int)$rid]);
        }

        $pdo->commit();

        // Reload reservations to get updated statuses
        $stmt = $pdo->prepare("
            SELECT r.res_id, r.total_cost, r.check_in, r.check_out,
                   r.reservation_status, r.payment_method,
                   a.room_type, c.fullname
            FROM   reservations r
            JOIN   accommodations a ON r.room_id   = a.room_id
            JOIN   customers      c ON r.customer_id = c.customer_id
            WHERE  r.res_id IN ($placeholders)
            ORDER  BY r.res_id ASC
        ");
        $stmt->execute($res_ids_arr);
        $reservations = $stmt->fetchAll();

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("PayMongo Return Update Error: " . $e->getMessage());
    }
}

// Clean up session PayMongo keys
unset($_SESSION['paymongo_link_id'], $_SESSION['paymongo_res_ids'], $_SESSION['paymongo_reference']);

$first = $reservations[0];
$check_in_fmt  = date('M d, Y', strtotime($first['check_in']));
$check_out_fmt = date('M d, Y', strtotime($first['check_out']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $paymongo_paid ? 'Payment Successful' : 'Payment Status' ?> | Nana's Place Resort</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(3,4,94,0.85), rgba(3,4,94,0.85)),
                        url('Backpic.jpg') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 40px 0;
        }
        .result-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 25px;
            padding: 40px;
            max-width: 680px;
            margin: auto;
            text-align: center;
        }
        .status-icon { font-size: 4.5rem; margin-bottom: 20px; }
        .icon-success { color: #4ade80; }
        .icon-pending { color: #fbbf24; }
        .icon-failed  { color: #f87171; }
        .receipt-line {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 10px 0;
            font-size: 0.9rem;
        }
        .receipt-line:last-child { border-bottom: none; }
        .total-line {
            display: flex;
            justify-content: space-between;
            padding: 14px 0 0;
            font-size: 1.15rem;
            font-weight: 700;
            border-top: 2px solid rgba(255,255,255,0.3);
            margin-top: 8px;
        }
        .badge-paid     { background: #4ade80; color: #052e16; }
        .badge-pending  { background: #fbbf24; color: #422006; }
        .badge-cancelled{ background: #f87171; color: #450a0a; }
        .room-badge {
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 0.82rem;
            margin: 3px;
            display: inline-block;
        }
        .btn-home {
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.4);
            font-weight: 600;
            border-radius: 10px;
            padding: 10px 24px;
            transition: background 0.2s;
        }
        .btn-home:hover { background: rgba(255,255,255,0.25); color: white; }
        .btn-dashboard {
            background: linear-gradient(135deg, #0040a3, #03045e);
            color: white;
            border: none;
            font-weight: 600;
            border-radius: 10px;
            padding: 10px 24px;
        }
        .btn-dashboard:hover { opacity: 0.9; color: white; }
        .ref-box {
            background: rgba(255,255,255,0.08);
            border: 1px dashed rgba(255,255,255,0.3);
            border-radius: 12px;
            padding: 12px 20px;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white; color: black; }
            .result-card { box-shadow: none; border: 1px solid #ccc; background: white; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="result-card shadow-lg">

        <?php if ($paymongo_paid): ?>
            <!-- ===================== PAID ===================== -->
            <i class="fas fa-check-circle status-icon icon-success"></i>
            <h2 class="fw-bold mb-1">Payment Successful!</h2>
            <p class="text-white-50 mb-3">
                Thank you, <strong><?= htmlspecialchars($first['fullname']) ?></strong>!
                Your reservation is now <span class="text-success fw-bold">Approved</span>.
            </p>

        <?php elseif ($payment_status === 'cancelled'): ?>
            <!-- =================== CANCELLED ================== -->
            <i class="fas fa-times-circle status-icon icon-failed"></i>
            <h2 class="fw-bold mb-1">Payment Cancelled</h2>
            <p class="text-white-50 mb-3">
                Your payment was cancelled or the link has expired.
                Your reservation is still <span class="text-warning fw-bold">Pending</span> —
                you can try paying again from your dashboard.
            </p>

        <?php else: ?>
            <!-- =================== PENDING ==================== -->
            <i class="fas fa-clock status-icon icon-pending"></i>
            <h2 class="fw-bold mb-1">Payment Pending</h2>
            <p class="text-white-50 mb-3">
                We haven't received your payment confirmation yet.
                If you've already paid, please wait a moment — it may still be processing.
            </p>

        <?php endif; ?>

        <!-- Reference number box -->
        <?php if (!empty($ref_number)): ?>
        <div class="ref-box no-print">
            <i class="fas fa-hashtag me-1 text-info"></i>
            PayMongo Reference: <strong class="text-info"><?= htmlspecialchars($ref_number) ?></strong>
        </div>
        <?php endif; ?>

        <!-- Reservation summary -->
        <div class="text-start my-3 p-3 bg-white bg-opacity-10 rounded-3">
            <h6 class="text-info fw-bold text-uppercase small mb-3">
                <i class="fas fa-receipt me-1"></i> Booking Summary
            </h6>

            <?php foreach ($reservations as $res): ?>
            <div class="receipt-line">
                <span>
                    <span class="room-badge"><?= htmlspecialchars($res['room_type']) ?></span>
                </span>
                <span class="fw-bold">
                    #RE-<?= str_pad($res['res_id'], 5, '0', STR_PAD_LEFT) ?>
                </span>
            </div>
            <?php endforeach; ?>

            <div class="receipt-line">
                <span><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-in</span>
                <span><?= $check_in_fmt ?></span>
            </div>
            <div class="receipt-line">
                <span><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-out</span>
                <span><?= $check_out_fmt ?></span>
            </div>
            <div class="receipt-line">
                <span>Payment Method</span>
                <span>
                    <i class="fas fa-credit-card me-1"></i>
                    <?= $paymongo_paid ? 'PayMongo (Online)' : 'PayMongo' ?>
                </span>
            </div>
            <div class="receipt-line">
                <span>Status</span>
                <span>
                    <?php if ($paymongo_paid): ?>
                        <span class="badge badge-paid px-3 py-1 rounded-pill">Approved</span>
                    <?php elseif ($payment_status === 'cancelled'): ?>
                        <span class="badge badge-cancelled px-3 py-1 rounded-pill">Cancelled</span>
                    <?php else: ?>
                        <span class="badge badge-pending px-3 py-1 rounded-pill">Pending</span>
                    <?php endif; ?>
                </span>
            </div>

            <div class="total-line">
                <span>Total Amount</span>
                <span class="text-info">₱<?= number_format($grand_total, 2) ?></span>
            </div>
        </div>

        <?php if ($paymongo_paid): ?>
        <p class="small text-white-50 mb-4">
            <i class="fas fa-info-circle me-1"></i>
            Please save your reference IDs and present them upon check-in.
        </p>
        <?php elseif ($payment_status !== 'cancelled'): ?>
        <p class="small text-white-50 mb-4">
            <i class="fas fa-sync-alt me-1"></i>
            Still processing? 
            <a href="paymongo_return.php?reservations=<?= urlencode($res_ids_str) ?>"
               class="text-info text-decoration-none">Refresh this page</a>
            after a few seconds.
        </p>
        <?php endif; ?>

        <!-- Action buttons -->
        <div class="d-flex gap-2 justify-content-center flex-wrap no-print">
            <?php if ($paymongo_paid): ?>
                <button onclick="window.print()" class="btn btn-home">
                    <i class="fas fa-print me-2"></i>Print Receipt
                </button>
            <?php endif; ?>
            <a href="customer_dashboard.php" class="btn btn-dashboard">
                <i class="fas fa-tachometer-alt me-2"></i>My Dashboard
            </a>
            <a href="index.php" class="btn btn-home">
                <i class="fas fa-home me-2"></i>Back to Home
            </a>
        </div>

    </div>
</div>
</body>
</html>
