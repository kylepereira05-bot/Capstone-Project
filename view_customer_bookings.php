<?php
session_start();
require 'auth_check.php'; // Ensures the user is logged in
require 'db.php';         // Database connection

// Role-Based Security: Kick out if not Staff or Admin
if (!isset($_SESSION['role'])) {
    header("Location: login_page.php");
    exit();
}

// 1. Check if Customer ID is provided
if (!isset($_GET['id'])) {
    header("Location: customer_list.php");
    exit();
}

$customer_id = $_GET['id'];

try {
    // 2. Fetch Customer Details
    $stmtCust = $pdo->prepare("SELECT fullname, contact_number FROM customers WHERE customer_id = ?");
    $stmtCust->execute([$customer_id]);
    $customer = $stmtCust->fetch();

    if (!$customer) {
        die("Customer not found.");
    }

    // 3. Fetch all bookings for this specific customer
    $stmtBookings = $pdo->prepare("
        SELECT r.*, a.room_type, a.price_per_night 
        FROM reservations r 
        JOIN accommodations a ON r.room_id = a.room_id 
        WHERE r.customer_id = ? 
        ORDER BY r.check_in DESC
    ");
    $stmtBookings->execute([$customer_id]);
    $bookings = $stmtBookings->fetchAll();

} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest History | Nana's Place Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; }
        .main-content { margin-left: 250px; padding: 40px; }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        /* Matching structural styles from admin modules */
        .content-card { background: white; border-radius: 15px; border: none; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .status-badge { border-radius: 50px; padding: 6px 14px; font-size: 0.75rem; font-weight: 600; }
        .text-navy { color: #03045e; }
    </style>
</head>
<body>

<!-- Exact Sidebar Copied from admin_panel.php -->
<div class="sidebar">
    <div class="text-center mb-4">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2">
        <h5 class="fw-bold">NANA'S ADMIN</h5>
        <span class="badge bg-info small"><?= $_SESSION['role'] ?></span>
    </div>
    <hr>
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        
        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_services.php"><i class="fas fa-concierge-bell me-2"></i> Services</a></li>
        <li class="nav-item"><a class="nav-link active" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Staff</a></li>
            <li class="nav-item"><a class="nav-link" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue</a></li>
        <?php endif; ?>
        
        <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>

    <!-- Calendar Widget -->
    <?php include 'admin_calendar_widget.php'; ?>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Booking History</h2>
            <p class="text-muted mb-0">Showing all stays for <strong><?= htmlspecialchars($customer['fullname']) ?></strong></p>
        </div>
        <a href="customer_list.php" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
    </div>

    <!-- Layout History Table Container -->
    <div class="content-card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Accommodation / Room</th>
                        <th>Check-in Date</th>
                        <th>Check-out Date</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="fas fa-calendar-times fa-3x text-light mb-3"></i>
                                <h5>No Booking History Found</h5>
                                <p class="small text-muted mb-0">This customer hasn't checked into any accommodations yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $res): ?>
                        <tr>
                            <td class="ps-3 fw-bold text-dark">
                                <?= htmlspecialchars($res['room_type']) ?>
                                <br><small class="text-muted fw-normal">ID: #RES-<?= $res['res_id'] ?></small>
                            </td>
                            <td>
                                <span class="text-dark"><i class="far fa-calendar-check me-1 text-primary"></i> <?= date('M d, Y', strtotime($res['check_in'])) ?></span>
                            </td>
                            <td>
                                <span class="text-dark"><i class="far fa-calendar-times me-1 text-danger"></i> <?= date('M d, Y', strtotime($res['check_out'])) ?></span>
                            </td>
                            <td class="text-navy fw-bold">
                                ₱<?= isset($res['total_price']) ? number_format($res['total_price'], 2) : number_format($res['price_per_night'], 2) ?>
                            </td>
                            <td>
                                <?php 
                                    $status = strtoupper($res['status'] ?? 'PENDING');
                                    switch ($status) {
                                        case 'APPROVED':
                                        case 'CONFIRMED':
                                        case 'COMPLETED':
                                            $badgeClass = 'bg-success-subtle text-success border-success-subtle';
                                            break;
                                        case 'REJECTED':
                                        case 'CANCELLED':
                                            $badgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
                                            break;
                                        default:
                                            $badgeClass = 'bg-warning-subtle text-warning border-warning-subtle';
                                            break;
                                    }
                                ?>
                                <span class="status-badge <?= $badgeClass ?> border text-uppercase"><?= $status ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>