<?php
session_start();
require 'db.php';
require 'paymongo_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res_id = $_POST['res_id'] ?? null;
    $amount = $_POST['amount'] ?? 0; // Total amount in PHP

    if ($res_id && $amount > 0) {
        // Define redirect callbacks
        $domain = "http://localhost/resort_2_0/"; // Adjust to your local or live domain
        $success_url = $domain . "payment_success.php?res_id=" . $res_id;
        $cancel_url = $domain . "payment_cancel.php?res_id=" . $res_id;

        $description = "Resort Reservation Deposit (Booking ID: #" . $res_id . ")";
        $remarks = "Nana's Place Reservation";

        $response = createPayMongoCheckoutSession($amount, $description, $remarks, $success_url, $cancel_url);

        if (isset($response['data']['attributes']['checkout_url'])) {
            $checkout_url = $response['data']['attributes']['checkout_url'];
            $checkout_session_id = $response['data']['id'];

            // Store checkout_session_id in database payments table for reference/validation
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET reference_number = ?, payment_status = 'Pending' 
                WHERE res_id = ?
            ");
            $stmt->execute([$checkout_session_id, $res_id]);

            // Redirect user to PayMongo Hosted Payment Portal
            header("Location: " . $checkout_url);
            exit();
        } else {
            echo "Failed to create payment session: " . print_r($response, true);
        }
    }
}