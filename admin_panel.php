<?php
session_start();
require 'auth_check.php'; // Ensures the user is logged in
require 'db.php';         // Database connection

// Role-Based Security: Kick out if not Staff or Admin
if (!isset($_SESSION['role'])) {
    header("Location: login_page.php");
    exit();
}

// Fetch some quick stats for the dashboard
$total_rooms = $pdo->query("SELECT COUNT(*) FROM accommodations")->fetchColumn();
$pending_res = $pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_status = 'Pending' OR status = 'Pending'")->fetchColumn();
$total_staff = $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn();
$approved_res = $pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_status = 'Approved' OR status = 'Approved'")->fetchColumn();
$current_guests = $pdo->query("SELECT COUNT(*) FROM reservations WHERE (reservation_status = 'Checked-in' OR status = 'Approved') AND check_in <= CURDATE() AND check_out > CURDATE()")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; overflow-y: auto; }
        .main-content { margin-left: 250px; padding: 40px; }
        .stat-card { border: none; border-radius: 15px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        /* Stretched, Dark Blue Theme Calendar Wrapper Container */
        .calendar-section-card {
            background: #03045e; /* Matches sidebar color */
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        .calendar-section-header {
            background-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            padding: 8px 20px; /* Reduced vertical padding */
            font-size: 0.9rem; /* Slightly smaller text */
            font-weight: 600;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .calendar-section-body {
            padding: 10px 20px; /* Reduced body padding */
            background: #03045e;
            max-height: 220px; /* Drastically limits the vertical height */
            overflow-y: auto;  /* Safely scrolls if the interior elements overflow */
        }

        /* Minimize space taken by internal widget tables */
        .calendar-section-body table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin: 0 !important;
        }
        .calendar-section-body th, 
        .calendar-section-body td {
            text-align: center !important;
            padding: 4px 4px !important; /* Extremely tight padding to squash rows closer */
            font-size: 0.85rem !important;
            color: #ffffff !important;
        }
        .calendar-section-body th {
            color: rgba(255, 255, 255, 0.6) !important;
            font-weight: 600 !important;
            text-transform: uppercase;
            font-size: 0.75rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2) !important;
        }
        .calendar-section-body td a,
        .calendar-section-body .day,
        .calendar-section-body .date {
            color: #ffffff !important; 
            font-weight: 500 !important;
            text-decoration: none !important;
        }
        .calendar-section-body text,
        .calendar-section-body p,
        .calendar-section-body span {
            color: #ffffff !important;
        }

        /* Clean styling for the custom inner scrollbar */
        .calendar-section-body::-webkit-scrollbar {
            width: 6px;
        }
        .calendar-section-body::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        .calendar-section-body::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-3">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2">
        <h5 class="fw-bold mb-1">NANA'S ADMIN</h5>
        <span class="badge bg-info small"><?= $_SESSION['role'] ?></span>
    </div>
    
    <hr>
    
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link active" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        
        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_services.php"><i class="fas fa-concierge-bell me-2"></i> Services</a></li>
        <li class="nav-item"><a class="nav-link" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Staff</a></li>
            <li class="nav-item"><a class="nav-link" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue</a></li>
        <?php endif; ?>
        
        <li class="nav-item mt-4 mb-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    
    <!-- Shortened, Full-width (Stretched) Dark Blue Calendar Row -->
    <div class="row mb-4">
        <div class="col-12"> 
            <div class="card calendar-section-card">
                <div class="calendar-section-header">
                    <i class="fas fa-calendar-alt me-2"></i> Resort Schedule Overview
                </div>
                <div class="calendar-section-body">
                    <?php include 'admin_calendar_widget.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
        <div class="text-muted"><?= date('F d, Y') ?></div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card stat-card bg-primary text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Total Rooms</h6>
                        <h2 class="fw-bold"><?= $total_rooms ?></h2>
                    </div>
                    <i class="fas fa-door-open fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-warning text-dark p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Pending Approvals</h6>
                        <h2 class="fw-bold"><?= $pending_res ?></h2>
                    </div>
                    <i class="fas fa-clock fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-info text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Current Guests</h6>
                        <h2 class="fw-bold"><?= $current_guests ?></h2>
                    </div>
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-success text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Approved Bookings</h6>
                        <h2 class="fw-bold"><?= $approved_res ?></h2>
                    </div>
                    <i class="fas fa-check-circle fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mb-4">Quick Actions & Features</h4>
    <div class="row g-4">
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-clipboard-check fa-3x text-warning mb-3"></i>
                <h5>Approvals</h5>
                <p class="text-muted small">Review & approve pending bookings.</p>
                <a href="manage_reservations.php" class="btn btn-outline-warning btn-sm">Review</a>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-door-open fa-3x text-info mb-3"></i>
                <h5>Current Guests</h5>
                <p class="text-muted small">View guests currently staying.</p>
                <a href="current_guests.php" class="btn btn-outline-info btn-sm">View</a>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-concierge-bell fa-3x text-info mb-3"></i>
                <h5>Services</h5>
                <p class="text-muted small">Manage resort services.</p>
                <a href="manage_services.php" class="btn btn-outline-info btn-sm">Manage</a>
            </div>
        </div>

        <?php if ($_SESSION['role'] === 'Admin'): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                <h5>Add Staff</h5>
                <p class="text-muted small">Register new employees.</p>
                <a href="manage_staff.php" class="btn btn-outline-primary btn-sm">Manage</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-plus-circle fa-3x text-success mb-3"></i>
                <h5>Add Room</h5>
                <p class="text-muted small">Add new accommodations.</p>
                <a href="add_room.php" class="btn btn-outline-success btn-sm">Add</a>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-list-alt fa-3x text-secondary mb-3"></i>
                <h5>Reservations</h5>
                <p class="text-muted small">Manage all bookings.</p>
                <a href="manage_reservations.php" class="btn btn-outline-secondary btn-sm">View All</a>
            </div>
        </div>

        <?php if ($_SESSION['role'] === 'Admin'): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center p-4">
                <i class="fas fa-file-invoice-dollar fa-3x text-success mb-3"></i>
                <h5>Revenue Report</h5>
                <p class="text-muted small">View financial reports.</p>
                <a href="revenue_report.php" class="btn btn-outline-success btn-sm">Reports</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>