<?php
session_start();
require 'auth_check.php'; // Ensures the user is logged in
require 'db.php';         // Database connection

// Role-Based Security Check
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Staff')) {
    header("Location: login_page.php");
    exit();
}

// Check if reservation ID is explicitly provided
if (!isset($_GET['id'])) {
    header("Location: manage_reservations.php");
    exit();
}

$res_id = $_GET['id'];

try {
    // Fetch full contextual reservation profile information
    $stmt = $pdo->prepare("
        SELECT r.*, 
               c.fullname, c.contact_number, c.email as customer_email,
               a.room_type, a.price_per_night, a.description as room_desc
        FROM reservations r
        JOIN customers c ON r.customer_id = c.customer_id
        JOIN accommodations a ON r.room_id = a.room_id
        WHERE r.res_id = ?
    ");
    $stmt->execute([$res_id]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        die("Reservation details not found in system directory.");
    }

    // Fetch linked service add-ons
    $stmtServices = $pdo->prepare("
        SELECT s.service_name, s.price 
        FROM booking_services bs
        JOIN services s ON bs.service_id = s.service_id
        WHERE bs.res_id = ?
    ");
    $stmtServices->execute([$res_id]);
    $added_services = $stmtServices->fetchAll();

} catch (PDOException $e) {
    die("System Processing Error: " . $e->getMessage());
}

// Time context computations
$checkInDate = new DateTime($reservation['check_in']);
$checkOutDate = new DateTime($reservation['check_out']);
$nights = $checkInDate->diff($checkOutDate)->days;
$nights = $nights > 0 ? $nights : 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Details | Nana's Place Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; z-index: 1000; }
        .main-content { margin-left: 250px; padding: 40px; }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        /* Consistent Admin Layout Styling Blocks */
        .content-card { background: white; border-radius: 15px; border: none; padding: 30px; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05); margin-bottom: 25px; }
        .detail-section-title { font-size: 0.9rem; font-weight: 700; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #edf2f7; padding-bottom: 8px; margin-bottom: 20px; }
        .info-label { font-size: 0.85rem; color: #6c757d; font-weight: 600; }
        .info-value { font-weight: 600; color: #212529; }
        .text-navy { color: #03045e; }
        .badge-status { border-radius: 50px; padding: 6px 16px; font-size: 0.8rem; font-weight: 600; display: inline-block; text-transform: uppercase; }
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
        <li class="nav-item"><a class="nav-link active" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_services.php"><i class="fas fa-concierge-bell me-2"></i> Services</a></li>
        <li class="nav-item"><a class="nav-link" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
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
    <!-- Header Block Component -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Reservation Profile</h2>
            <p class="text-muted mb-0">Tracking Parameter Ref: <strong>#RES-<?= $reservation['res_id'] ?></strong></p>
        </div>
        <a href="manage_reservations.php" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Records
        </a>
    </div>

    <div class="row">
        <!-- Main Profile Info -->
        <div class="col-lg-8">
            <!-- Customer & Stay Core Data Card -->
            <div class="content-card shadow-sm">
                <div class="detail-section-title"><i class="fas fa-user-tag me-2 text-primary"></i>Guest & Accommodation Information</div>
                
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <small class="info-label d-block">Full Name</small>
                        <span class="info-value text-dark fs-5"><?= htmlspecialchars($reservation['fullname']) ?></span>
                    </div>
                    <div class="col-md-6">
                        <small class="info-label d-block">Contact Assignment</small>
                        <span class="info-value text-dark fs-5"><?= htmlspecialchars($reservation['contact_number']) ?></span>
                    </div>
                    <div class="col-md-6">
                        <small class="info-label d-block">Assigned Accommodation</small>
                        <span class="info-value text-navy fs-5"><i class="fas fa-bed me-2"></i><?= htmlspecialchars($reservation['room_type']) ?></span>
                    </div>
                    <div class="col-md-6">
                        <small class="info-label d-block">Base Price Rate</small>
                        <span class="info-value text-dark fs-5">₱<?= number_format($reservation['price_per_night'], 2) ?> / night</span>
                    </div>
                </div>

                <div class="detail-section-title"><i class="fas fa-calendar-alt me-2 text-primary"></i>Stay Duration Timeline</div>
                <div class="row g-3 text-center bg-light p-3 rounded-3 border mb-4">
                    <div class="col-md-4 border-end">
                        <small class="info-label d-block text-uppercase">Check-In</small>
                        <span class="fw-bold text-success fs-5"><i class="far fa-calendar-check me-2"></i><?= date('M d, Y', strtotime($reservation['check_in'])) ?></span>
                    </div>
                    <div class="col-md-4 border-end">
                        <small class="info-label d-block text-uppercase">Check-Out</small>
                        <span class="fw-bold text-danger fs-5"><i class="far fa-calendar-times me-2"></i><?= date('M d, Y', strtotime($reservation['check_out'])) ?></span>
                    </div>
                    <div class="col-md-4">
                        <small class="info-label d-block text-uppercase">Total Duration</small>
                        <span class="fw-bold text-dark fs-5"><i class="fas fa-moon me-2"></i><?= $nights ?> Night<?= $nights != 1 ? 's' : '' ?></span>
                    </div>
                </div>

                <!-- Services Add-on Summary list -->
                <div class="detail-section-title"><i class="fas fa-concierge-bell me-2 text-primary"></i>Requested Add-on Services</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Service Description</th>
                                <th class="text-end">Service Charge</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($added_services)): ?>
                                <tr>
                                    <td colspan="2" class="text-muted small italic py-3 text-center">No structural service additions attached to this booking sequence.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($added_services as $svc): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($svc['service_name']) ?></td>
                                        <td class="text-end fw-bold text-navy">₱<?= number_format($svc['price'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar Summary Module Panel Block (Status / Billing Actions) -->
        <div class="col-lg-4">
            <div class="content-card shadow-sm text-center">
                <div class="detail-section-title text-start"><i class="fas fa-info-circle me-2 text-primary"></i>Booking Status</div>
                
                <div class="my-3">
                    <?php 
                        $status = strtoupper($reservation['reservation_status'] ?? 'PENDING');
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
                    <span class="badge-status <?= $badgeClass ?> border w-100 py-2 fs-6"><?= $status ?></span>
                </div>

                <div class="text-start mt-4 bg-light p-3 rounded-3 border">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Accommodations Cost:</span>
                        <span class="fw-bold text-dark">₱<?= number_format($reservation['price_per_night'] * $nights, 2) ?></span>
                    </div>
                    <?php 
                        $srvTotal = 0;
                        foreach($added_services as $s) { $srvTotal += $s['price']; }
                        if($srvTotal > 0):
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Services Total:</span>
                        <span class="fw-bold text-dark">₱<?= number_format($srvTotal, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-navy">Invoice Total:</span>
                        <span class="fw-bold text-navy fs-5">₱<?= number_format($reservation['total_cost'], 2) ?></span>
                    </div>
                </div>

                <?php if(!empty($reservation['approval_notes'])): ?>
                    <div class="text-start mt-3 p-3 bg-warning-subtle border border-warning-subtle rounded-3 small">
                        <strong>Tracking System Logs:</strong><br>
                        <span class="text-dark"><?= htmlspecialchars($reservation['approval_notes']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>