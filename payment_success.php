<?php
session_start();
require 'db.php';

$res_id = $_GET['res_id'] ?? null;

if ($res_id) {
    // Update payment record in database
    $stmt = $pdo->prepare("
        UPDATE payments 
        SET payment_status = 'Paid', 
            paid_at = NOW() 
        WHERE res_id = ?
    ");
    $stmt->execute([$res_id]);

    // Update reservation status
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET reservation_status = 'Approved' 
        WHERE res_id = ?
    ");
    $stmt->execute([$res_id]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Payment Successful</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">
    <div class="card p-5 text-center shadow border-0" style="max-width: 450px;">
        <i class="fas fa-check-circle text-success display-1 mb-3"></i>
        <h3>Payment Successful!</h3>
        <p class="text-muted">Your booking reference #<?= htmlspecialchars($res_id) ?> has been confirmed.</p>
        <a href="customer_dashboard.php" class="btn btn-primary">Return to Dashboard</a>
    </div>
</body>
</html>