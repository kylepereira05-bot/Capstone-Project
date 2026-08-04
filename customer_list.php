<?php
session_start();
require 'auth_check.php'; // Ensures the user is logged in
require 'db.php';         // Database connection

// Role-Based Security: Kick out if not Staff or Admin
if (!isset($_SESSION['role'])) {
    header("Location: login_page.php");
    exit();
}

try {
    // 1. Fetch all registered customers
    $stmt = $pdo->query("SELECT customer_id, fullname, contact_number FROM customers ORDER BY customer_id DESC");
    $customers = $stmt->fetchAll();

    // 2. Fetch dynamic stats for top summary cards
    $total_guests_count = count($customers);
    
    $active_guests_count = $pdo->query("SELECT COUNT(DISTINCT customer_id) FROM reservations 
        WHERE (status = 'Approved' OR status = 'Checked-in' OR reservation_status = 'Approved' OR reservation_status = 'Checked-in') 
        AND check_in <= CURDATE() AND check_out > CURDATE()")->fetchColumn();

} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest List | Nana's Place</title>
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
        
        /* Layout formatting for the custom components inside the table */
        .content-card { background: white; border-radius: 15px; border: none; padding: 25px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); }
        .avatar-circle { width: 45px; height: 45px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #03045e; font-weight: bold; border: 1px solid #dee2e6; }
    </style>
</head>
<body>

<!-- Sidebar matching admin_panel layout with calendar removed -->
<div class="sidebar">
    <div class="text-center mb-3">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2">
        <h5 class="fw-bold mb-1">NANA'S ADMIN</h5>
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
        
        <li class="nav-item mt-4 mb-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<!-- Main Workspace Content Section -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Guest Registry</h2>
        <div class="text-muted"><?= date('F d, Y') ?></div>
    </div>

    <!-- Metric Analytics Panels matching main admin panel layout styles -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card stat-card bg-primary text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Total Accounts</h6>
                        <h2 class="fw-bold mb-0"><?= $total_guests_count ?></h2>
                    </div>
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-info text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Active Today</h6>
                        <h2 class="fw-bold mb-0"><?= $active_guests_count ?></h2>
                    </div>
                    <i class="fas fa-door-open fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Layout Table -->
    <h4 class="mb-4">Registered Customer Directory</h4>
    <div class="content-card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Guest Profile Info</th>
                        <th>Contact Number</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">
                                <i class="fas fa-user-slash fa-3x text-light mb-3"></i>
                                <h5>No Registered Guests Found</h5>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $guest): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-3">
                                            <?= !empty($guest['fullname']) ? strtoupper(substr(trim($guest['fullname']), 0, 1)) : 'G' ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($guest['fullname']) ?></div>
                                            <small class="text-muted">ID: #CUST-<?= $guest['customer_id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-secondary">
                                        <i class="fas fa-phone-alt me-1 text-muted small"></i> 
                                        <?= htmlspecialchars($guest['contact_number'] ?? 'Not provided') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="view_customer_bookings.php?id=<?= $guest['customer_id'] ?>" class="btn btn-sm btn-outline-info rounded-pill px-3 shadow-sm">
                                        <i class="fas fa-history me-1"></i> View History
                                    </a>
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