<?php
session_start();
require 'auth_check.php'; // Ensures the user is logged in
require 'db.php';         // Database connection

// Role-Based Security: Kick out if not Admin (matching admin_panel check)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: admin_panel.php?error=unauthorized");
    exit();
}

try {
    // 1. Fetch Total Revenue by Method
    $stmt = $pdo->query("SELECT payment_method, SUM(amount) as total 
                         FROM payments 
                         WHERE payment_status = 'Paid' 
                         GROUP BY payment_method");
    $method_totals = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $walkin_total = $method_totals['Walk-in'] ?? 0;
    $online_total = $method_totals['Online'] ?? 0;
    $grand_total = $walkin_total + $online_total;

    // 2. Fetch Detailed Transaction History
    $query = "SELECT p.*, c.fullname, a.room_type 
              FROM payments p
              JOIN reservations r ON p.res_id = r.res_id
              JOIN customers c ON r.customer_id = c.customer_id
              JOIN accommodations a ON r.room_id = a.room_id
              ORDER BY p.transaction_date DESC";
    $transactions = $pdo->query($query)->fetchAll();

} catch (PDOException $e) {
    die("Report Error: " . $e->getMessage());
}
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
        /* Exact Identical Styles from admin_panel.php */
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; overflow-y: auto; }
        .main-content { margin-left: 250px; padding: 40px; }
        .stat-card { border: none; border-radius: 15px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>

<!-- Sidebar matching admin_panel structural format layout (Calendar Widget Block Removed) -->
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
        <li class="nav-item"><a class="nav-link" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Staff</a></li>
            <li class="nav-item"><a class="nav-link active" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue</a></li>
        <?php endif; ?>
        
        <li class="nav-item mt-4 mb-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Financial Reports</h2>
        <div class="d-flex align-items-center gap-3">
            <div class="text-muted"><?= date('F d, Y') ?></div>
            <a href="export_revenue.php" class="btn btn-success btn-sm"><i class="fas fa-file-excel me-2"></i>Excel</a>
        </div>
    </div>

    <!-- Metrics Cards styled exactly like admin_panel blocks -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card stat-card bg-primary text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Cash on Hand</h6>
                        <h2 class="fw-bold">₱<?= number_format($walkin_total, 2) ?></h2>
                    </div>
                    <i class="fas fa-wallet fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-success text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Online Payments</h6>
                        <h2 class="fw-bold">₱<?= number_format($online_total, 2) ?></h2>
                    </div>
                    <i class="fas fa-globe fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-info text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Grand Total</h6>
                        <h2 class="fw-bold">₱<?= number_format($grand_total, 2) ?></h2>
                    </div>
                    <i class="fas fa-peseta-sign fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Layout Block -->
    <div class="card shadow-sm border-0 p-4">
        <h4 class="mb-4">Recent Transactions</h4>
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Guest</th>
                        <th>Cottage</th>
                        <th>Method</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td class="small"><?= date('M d, Y | h:i A', strtotime($tx['transaction_date'])) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($tx['fullname']) ?></td>
                        <td><?= htmlspecialchars($tx['room_type']) ?></td>
                        <td>
                            <?php 
                                $isWalkin = $tx['payment_method'] == 'Walk-in';
                                $badgeClass = $isWalkin ? 'bg-primary text-white' : 'bg-success text-white';
                            ?>
                            <span class="badge <?= $badgeClass ?> p-2">
                                <?= htmlspecialchars($tx['payment_method']) ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold">₱<?= number_format($tx['amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>