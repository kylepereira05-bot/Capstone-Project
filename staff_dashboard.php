<?php
session_start();
// Security Check: Only allow 'staff' or 'admin'
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin')) {
    header("Location: login_page.php");
    exit();
}
require 'db.php';

// Fetch all PENDING bookings for the staff to process
$stmt = $pdo->query("SELECT b.*, c.fullname, c.email, c.phone, a.room_type 
                     FROM reservations b 
                     JOIN customers c ON b.customer_id = c.customer_id 
                     JOIN accommodations a ON b.room_id = a.room_id 
                     WHERE b.reservation_status = 'Pending' OR b.status = 'Pending'
                     ORDER BY b.check_in ASC");
$pending_bookings = $stmt->fetchAll();

// Get stats
$total_pending = count($pending_bookings);
$total_approved = $pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_status = 'Approved' OR status = 'Approved'")->fetchColumn();
$current_guests = $pdo->query("SELECT COUNT(*) FROM reservations WHERE (reservation_status = 'Checked-in' OR status = 'Approved') AND check_in <= CURDATE() AND check_out > CURDATE()")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .sidebar { 
            height: 100vh; 
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%);
            color: white; 
            padding: 30px 20px; 
            position: fixed; 
            width: 260px;
            overflow-y: auto;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .main-content { margin-left: 260px; padding: 40px; }
        .header-box {
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .nav-link { 
            color: rgba(255,255,255,0.8); 
            border-radius: 10px; 
            margin-bottom: 10px;
            transition: all 0.3s;
            padding: 12px 15px !important;
        }
        .nav-link:hover, .nav-link.active { 
            color: white; 
            background: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            padding: 25px;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            text-align: center;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        .stat-card h6 { color: #666; font-size: 0.9rem; }
        .stat-card h2 { color: #03045e; font-weight: 700; }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .card:hover {
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        .booking-row {
            border-bottom: 1px solid #f0f0f0;
            padding: 20px 0;
            transition: all 0.3s;
        }
        .booking-row:hover {
            background: #f9f9ff;
        }
        .booking-row:last-child {
            border-bottom: none;
        }
        .badge-pending {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: white;
        }
        .btn-approve {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            border: none;
            color: white;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,212,255,0.3);
            color: white;
        }
        .section-title {
            color: #03045e;
            font-weight: 700;
            padding-bottom: 15px;
            border-bottom: 3px solid #00d4ff;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="text-center mb-5">
        <img src="logo n.jpg" width="70" height="70" class="rounded-circle border-3 border-light mb-3" onerror="this.src='https://via.placeholder.com/70'">
        <h5 class="fw-bold">STAFF DESK</h5>
        <p class="small opacity-75 mb-0"><?= htmlspecialchars($_SESSION['full_name']) ?></p>
        <span class="badge bg-light text-dark px-3 py-2 mt-2">Staff Member</span>
    </div>
    <hr class="bg-light">
    <ul class="nav flex-column">
        <li class="nav-item"><a href="staff_dashboard.php" class="nav-link active"><i class="fas fa-home me-2"></i> Dashboard</a></li>
        <li class="nav-item"><a href="manage_reservations.php" class="nav-link"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a href="current_guests.php" class="nav-link"><i class="fas fa-door-open me-2"></i> Current Guests</a></li>
        <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-eye me-2"></i> View Site</a></li>
        <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="header-box">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="fas fa-home me-2"></i> Staff Dashboard
                </h2>
                <p class="small opacity-75 mb-0">Manage guest reservations and bookings</p>
            </div>
            <div class="text-end">
                <div class="text-light opacity-75">Today</div>
                <div class="fw-bold fs-6"><?= date('M d, Y') ?></div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card">
                <i class="fas fa-clock fa-2x text-warning mb-3"></i>
                <h6>Pending Approvals</h6>
                <h2><?= $total_pending ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                <h6>Approved Bookings</h6>
                <h2><?= $total_approved ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <i class="fas fa-users fa-2x text-info mb-3"></i>
                <h6>Current Guests</h6>
                <h2><?= $current_guests ?></h2>
            </div>
        </div>
    </div>

    <!-- Pending Bookings Section -->
    <div class="card p-4">
        <h4 class="section-title">
            <i class="fas fa-hourglass-half me-2"></i> Pending Approvals
        </h4>
        
        <?php if (!empty($pending_bookings)): ?>
            <div>
                <?php foreach($pending_bookings as $booking): ?>
                <div class="booking-row">
                    <div class="row align-items-center">
                        <div class="col-md-5">
                            <div>
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($booking['fullname']) ?></h6>
                                <p class="small text-muted mb-1">
                                    <i class="fas fa-phone me-1"></i> <?= htmlspecialchars($booking['phone'] ?? 'N/A') ?>
                                </p>
                                <p class="small text-muted">
                                    <i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($booking['email'] ?? 'N/A') ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div>
                                <p class="small text-muted mb-1">Room</p>
                                <p class="fw-bold"><?= htmlspecialchars($booking['room_type']) ?></p>
                                <div class="d-flex gap-2 mt-2">
                                    <span class="badge bg-info small"><?= $booking['check_in'] ?></span>
                                    <span class="badge bg-danger small"><?= $booking['check_out'] ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <span class="badge badge-pending mb-3">Pending Review</span>
                            <div>
                                <a href="reservation_approval.php" class="btn btn-approve btn-sm px-4">
                                    <i class="fas fa-check-circle me-1"></i> Review
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-success border-0 mb-0">
                <i class="fas fa-check-circle me-2"></i> <strong>All set!</strong> No pending approvals at this time.
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="row g-4 mt-5">
        <div class="col-md-6 col-lg-4">
            <div class="card p-4 text-center">
                <i class="fas fa-list fa-2x text-info mb-3"></i>
                <h5 class="fw-bold mb-2">All Reservations</h5>
                <p class="text-muted small mb-3">View and manage all reservations</p>
                <a href="manage_reservations.php" class="btn btn-outline-info btn-sm rounded-pill">View</a>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card p-4 text-center">
                <i class="fas fa-door-open fa-2x text-success mb-3"></i>
                <h5 class="fw-bold mb-2">Current Guests</h5>
                <p class="text-muted small mb-3">See who's staying now</p>
                <a href="current_guests.php" class="btn btn-outline-success btn-sm rounded-pill">View</a>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card p-4 text-center">
                <i class="fas fa-globe fa-2x text-primary mb-3"></i>
                <h5 class="fw-bold mb-2">Website</h5>
                <p class="text-muted small mb-3">View the resort site</p>
                <a href="index.php" class="btn btn-outline-primary btn-sm rounded-pill">Visit</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>