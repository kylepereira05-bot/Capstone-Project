<?php
session_start();
require 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

try {
    // Fetch bookings joined with accommodation details
    $query = "SELECT r.*, a.room_type, a.price_per_night, a.image_path 
              FROM reservations r 
              LEFT JOIN accommodations a ON r.room_id = a.room_id 
              WHERE r.customer_id = ? 
              ORDER BY r.check_in DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$customer_id]);
    $my_bookings = $stmt->fetchAll();

    // Fetch dynamic quick metrics for the customer dashboard
    $total_bookings = count($my_bookings);
    
    $pending_count = 0;
    $approved_count = 0;
    foreach ($my_bookings as $b) {
        $st = strtoupper($b['status'] ?? 'PENDING');
        if ($st === 'PENDING') $pending_count++;
        if ($st === 'APPROVED' || $st === 'CONFIRMED') $approved_count++;
    }

} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        
        /* Matching the Admin Panel Sidebar Structure */
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; z-index: 1000; }
        .main-content { margin-left: 250px; padding: 40px; }
        
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        .nav-link i { width: 25px; }

        /* Admin Style Metric Stat Cards */
        .stat-card { border: none; border-radius: 15px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        
        /* Clean Listing Cards layout */
        .content-card { background: white; border-radius: 15px; border: none; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .room-thumb { width: 70px; height: 55px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        .status-badge { border-radius: 50px; padding: 6px 14px; font-size: 0.75rem; font-weight: 600; }
        
        .text-navy { color: #03045e; }
        .btn-add-booking { background: #0077b6; color: white; border-radius: 10px; font-weight: 600; transition: 0.3s; }
        .btn-add-booking:hover { background: #03045e; color: white; }
    </style>
</head>

<body>

    <!-- Left-Side Dashboard Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2">
            <h5 class="fw-bold">NANA'S PLACE</h5>
            <span class="badge bg-info small">Customer Portal</span>
        </div>
        <hr>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="customer_dashboard.php">
                    <i class="fas fa-chart-line me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home me-2"></i> Main Website
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="booking_form_new.php">
                    <i class="fas fa-plus-circle me-2"></i> Book a Cottage
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Dynamic Interface Area -->
    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Welcome Back!</h2>
                <p class="text-muted mb-0">Manage your resort reservations and check-in details below.</p>
            </div>
            <a href="index.php#cottages" class="btn btn-add-booking px-4 py-2 shadow-sm">
                <i class="fas fa-plus me-2"></i>New Reservation
            </a>
        </div>

        <!-- System Message Triggers -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($_GET['msg']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Summary Analytics Panels -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card stat-card bg-primary text-white p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>Total Bookings</h6>
                            <h2 class="fw-bold"><?= $total_bookings ?></h2>
                        </div>
                        <i class="fas fa-folder-open fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-warning text-dark p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>Pending Approvals</h6>
                            <h2 class="fw-bold"><?= $pending_count ?></h2>
                        </div>
                        <i class="fas fa-clock fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-success text-white p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>Approved Stays</h6>
                            <h2 class="fw-bold"><?= $approved_count ?></h2>
                        </div>
                        <i class="fas fa-check-circle fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Listing Table Section -->
        <h4 class="fw-bold mb-4">Your Reservation History</h4>
        <div class="content-card shadow-sm">
            <?php if (empty($my_bookings)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-4x text-light mb-3"></i>
                    <h5 class="text-muted">You haven't made any bookings yet.</h5>
                    <p class="text-muted small mb-0">Ready for a vacation? Browse our cottages now!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Accommodation Info</th>
                                <th>Cottage Type</th>
                                <th>Stay Period</th>
                                <th>Total Price</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_bookings as $booking): ?>
                                <tr>
                                    <td class="ps-3">
                                        <?php
                                        $image_name = !empty($booking['image_path']) ? $booking['image_path'] : 'logo n.jpg';
                                        $imgPath = 'uploads/' . $image_name;
                                        if (!file_exists($imgPath) || empty($booking['image_path'])) {
                                            $imgPath = 'logo n.jpg';
                                        }
                                        ?>
                                        <img src="<?= $imgPath ?>" class="room-thumb shadow-sm" onerror="this.src='logo n.jpg'">
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?= !empty($booking['room_type']) ? htmlspecialchars($booking['room_type']) : 'Multiple Accommodations / Package' ?>
                                        <br><small class="text-muted">ID: #RES-<?= $booking['res_id'] ?></small>
                                    </td>
                                    <td class="small">
                                        <div class="text-dark"><i class="far fa-calendar-check me-1 text-primary"></i> <strong>In:</strong> <?= date('M d, Y', strtotime($booking['check_in'])) ?></div>
                                        <div class="text-muted"><i class="far fa-calendar-times me-1 text-danger"></i> <strong>Out:</strong> <?= date('M d, Y', strtotime($booking['check_out'])) ?></div>
                                    </td>
                                    <td class="fw-bold text-navy">
                                        ₱<?= isset($booking['total_price']) ? number_format($booking['total_price'], 2) : (!empty($booking['price_per_night']) ? number_format($booking['price_per_night'], 2) : '0.00') ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status = strtoupper($booking['status'] ?? 'PENDING');
                                        switch ($status) {
                                            case 'APPROVED':
                                            case 'CONFIRMED':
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
                                        <span class="status-badge <?= $badgeClass ?> border text-uppercase">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group">
                                            <?php if ($status !== 'REJECTED' && $status !== 'CANCELLED'): ?>
                                                <a href="print_receipt.php?id=<?= htmlspecialchars($booking['res_id']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3 me-1 shadow-sm">
                                                    <i class="fas fa-print me-1"></i> Receipt
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($status === 'PENDING'): ?>
                                                <a href="cancel_booking.php?id=<?= htmlspecialchars($booking['res_id']); ?>"
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm"
                                                    onclick="return confirm('Are you sure you want to cancel this reservation?')">
                                                    <i class="fas fa-times me-1"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>