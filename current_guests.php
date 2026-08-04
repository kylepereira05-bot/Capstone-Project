<?php
session_start();
require 'auth_check.php';
require 'db.php';

// Check if user is admin/staff
if (!isset($_SESSION['role'])) {
    header("Location: login_page.php");
    exit();
}

// Fetch current guests (checked-in guests)
try {
    $query = "
        SELECT r.*, c.fullname, c.contact_number, a.room_type
        FROM reservations r
        JOIN customers c ON r.customer_id = c.customer_id
        JOIN accommodations a ON r.room_id = a.room_id
        WHERE r.reservation_status IN ('Approved', 'Checked-in')
        AND r.check_in <= CURDATE()
        AND r.check_out > CURDATE()
        ORDER BY r.check_in DESC
    ";
    $stmt = $pdo->query($query);
    $current_guests = $stmt->fetchAll();

    // Get statistics
    $stats_query = "
        SELECT 
            COUNT(*) as total_guests,
            COUNT(DISTINCT room_id) as occupied_rooms
        FROM reservations
        WHERE reservation_status IN ('Approved', 'Checked-in')
        AND check_in <= CURDATE()
        AND check_out > CURDATE()
    ";
    $stats = $pdo->query($stats_query)->fetch();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Guests | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Poppins', sans-serif;
        }

        .sidebar {
            height: 100vh;
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%);
            color: white;
            padding: 20px;
            position: fixed;
            width: 250px;
            transition: 0.3s;
            z-index: 1000;
            box-shadow: 5px 0 20px rgba(0, 0, 0, 0.1);
        }

        .main-content {
            margin-left: 250px;
            padding: 40px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.7);
            border-radius: 8px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            color: white;
            background: rgba(0, 212, 255, 0.2);
        }

        .stat-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .guest-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            background: white;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .guest-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .guest-header {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            color: white;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .guest-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-approved {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            color: white;
        }

        .status-checked-in {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: white;
        }

        .info-row {
            display: flex;
            gap: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #999;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .info-value {
            color: #333;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-4">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2" style="border-color: rgba(255, 255, 255, 0.3) !important;">
        <h5 class="fw-bold">NANA'S ADMIN</h5>
        <span class="badge bg-info small"><?= $_SESSION['role'] ?></span>
    </div>
    <hr style="border-color: rgba(255, 255, 255, 0.2);">
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Manage Staff</a></li>
            <li class="nav-item"><a class="nav-link" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue Report</a></li>
        <?php endif; ?>

        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link active" href="current_guests.php"><i class="fas fa-users me-2"></i> Current Guests</a></li>
        <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">
            <i class="fas fa-door-open me-2 text-primary"></i> Currently Staying Guests
        </h2>
        <div class="text-muted"><?= date('F d, Y') ?></div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #00d4ff, #00a8e8); color: white; border-radius: 12px;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">TOTAL GUESTS</h6>
                        <h3 class="fw-bold mb-0"><?= $stats['total_guests'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800); color: white; border-radius: 12px;">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">OCCUPIED ROOMS</h6>
                        <h3 class="fw-bold mb-0"><?= $stats['occupied_rooms'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #00c853, #00c853); color: white; border-radius: 12px;">
                        <i class="fas fa-signal"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">OCCUPANCY RATE</h6>
                        <h3 class="fw-bold mb-0"><?= round(($stats['occupied_rooms'] / ($pdo->query("SELECT COUNT(*) FROM accommodations")->fetchColumn())) * 100, 1) ?>%</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Guests List -->
    <div>
        <h5 class="fw-bold mb-3"><i class="fas fa-list me-2 text-primary"></i> Guest Details</h5>
        
        <?php if (empty($current_guests)): ?>
            <div class="card guest-card">
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p class="text-muted">No guests currently staying</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($current_guests as $guest): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="guest-card">
                            <div class="guest-header">
                                <div class="guest-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold"><?= htmlspecialchars($guest['fullname']) ?></h6>
                                    <small><?= htmlspecialchars($guest['room_type']) ?></small>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="mb-3">
                                    <span class="status-badge status-<?= strtolower(str_replace('-', '', $guest['reservation_status'])) ?>">
                                        <?= $guest['reservation_status'] ?>
                                    </span>
                                </div>

                                <div class="info-row">
                                    <div>
                                        <div class="info-label"><i class="fas fa-phone me-1"></i> Contact</div>
                                        <div class="info-value"><?= htmlspecialchars($guest['contact_number']) ?></div>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div>
                                        <div class="info-label"><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-in</div>
                                        <div class="info-value"><?= date('M d, Y', strtotime($guest['check_in'])) ?></div>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div>
                                        <div class="info-label"><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-out</div>
                                        <div class="info-value"><?= date('M d, Y', strtotime($guest['check_out'])) ?></div>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div>
                                        <div class="info-label"><i class="fas fa-moon me-1"></i> Duration</div>
                                        <div class="info-value">
                                            <?php 
                                            $nights = (new DateTime($guest['check_out']))->diff(new DateTime($guest['check_in']))->days;
                                            echo $nights . ' night' . ($nights !== 1 ? 's' : '');
                                            ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div>
                                        <div class="info-label"><i class="fas fa-wallet me-1"></i> Total</div>
                                        <div class="info-value">₱<?= number_format($guest['total_cost'], 2) ?></div>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <a href="manage_reservations.php?id=<?= $guest['res_id'] ?>" class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                                        <i class="fas fa-eye me-1"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
