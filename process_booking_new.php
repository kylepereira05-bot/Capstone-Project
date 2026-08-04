<?php
session_start();
require 'db.php';

// Security check
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php?msg=Please login to continue");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Validate input
$check_in = $_POST['check_in'] ?? null;
$check_out = $_POST['check_out'] ?? null;
$rooms = $_POST['rooms'] ?? [];
$services = $_POST['services'] ?? [];
$payment_method = $_POST['payment_method'] ?? 'Walk-in';

if (!$check_in || !$check_out || empty($rooms)) {
    header("Location: booking_form_new.php?error=invalid_data");
    exit();
}

// Validate dates
$start = new DateTime($check_in);
$end = new DateTime($check_out);

if ($end <= $start) {
    header("Location: booking_form_new.php?error=invalid_dates");
    exit();
}

try {
    $pdo->beginTransaction();

    // Calculate nights
    $nights = $start->diff($end)->days;
    $booking_ids = [];

    // Process each room as a separate reservation
    foreach ($rooms as $room_id) {
        // Verify room exists and is available
        $stmt = $pdo->prepare("SELECT * FROM accommodations WHERE room_id = ? AND status = 'Available'");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch();

        if (!$room) {
            throw new Exception("Room not available");
        }

        // Check for date conflicts
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM reservations 
            WHERE room_id = ? 
            AND reservation_status IN ('Approved', 'Checked-in')
            AND (
                (check_in <= ? AND check_out > ?)
                OR (check_in < ? AND check_out >= ?)
                OR (check_in >= ? AND check_out <= ?)
            )
        ");
        $stmt->execute([$room_id, $check_out, $check_in, $check_out, $check_in, $check_in, $check_out]);
        $conflict = $stmt->fetch();

        if ($conflict['count'] > 0) {
            throw new Exception("Date conflict for " . $room['room_type']);
        }

        // Calculate room cost
        $room_cost = $room['price_per_night'] * $nights;

        // Create reservation
        $stmt = $pdo->prepare("
            INSERT INTO reservations (
                customer_id, room_id, check_in, check_out, 
                reservation_status, payment_method, payment_status, total_cost
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $customer_id,
            $room_id,
            $check_in,
            $check_out,
            'Pending',
            $payment_method,
            'Pending',
            $room_cost
        ]);

        $res_id = $pdo->lastInsertId();
        $booking_ids[] = $res_id;
    }

    // Process services if any
    $total_service_cost = 0;
    foreach ($services as $service_id) {
        // Get service details
        $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ? AND status = 'Available'");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();

        if ($service) {
            // Add service to all bookings
            foreach ($booking_ids as $res_id) {
                $stmt = $pdo->prepare("
                    INSERT INTO booking_services (res_id, service_id, quantity, price_at_booking)
                    VALUES (?, ?, 1, ?)
                ");
                $stmt->execute([$res_id, $service_id, $service['price']]);
            }
            $total_service_cost += $service['price'];
        }
    }

    // Update total cost for all bookings to include service costs
    $updated_total = ($pdo->query("SELECT price_per_night FROM accommodations WHERE room_id = " . current($rooms))->fetch()['price_per_night'] * $nights) + $total_service_cost;
    
    foreach ($booking_ids as $res_id) {
        $stmt = $pdo->prepare("UPDATE reservations SET total_cost = total_cost + ? WHERE res_id = ?");
        $stmt->execute([$total_service_cost, $res_id]);
    }

    // Create payment record - Payment will be processed after admin approval
    foreach ($booking_ids as $res_id) {
        // Get staff ID (default to first staff for now)
        $stmt = $pdo->query("SELECT staff_id FROM staff WHERE role = 'Admin' LIMIT 1");
        $staff = $stmt->fetch();
        $staff_id = $staff['staff_id'] ?? 1;

        // Get total amount for this booking
        $stmt = $pdo->prepare("SELECT total_cost FROM reservations WHERE res_id = ?");
        $stmt->execute([$res_id]);
        $booking = $stmt->fetch();

        $stmt = $pdo->prepare("
            INSERT INTO payments (res_id, staff_id, payment_method, amount, payment_status, approval_required)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([
            $res_id,
            $staff_id,
            $payment_method,
            $booking['total_cost'],
            'Pending'
        ]);
    }

    // Commit transaction
    $pdo->commit();

    // Redirect to success page with booking IDs
    $booking_list = implode(',', $booking_ids);

    if ($payment_method === 'PayMongo') {
        header("Location: paymongo_checkout.php?reservations=" . urlencode($booking_list));
        exit();
    }

    header("Location: booking_success.php?reservations=" . urlencode($booking_list));
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Booking Error: " . $e->getMessage());
    header("Location: booking_form_new.php?error=booking_failed&msg=" . urlencode($e->getMessage()));
    exit();
}
?>
