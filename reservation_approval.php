<?php
session_start();
require 'auth_check.php';
require 'db.php';

// Security check
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Staff')) {
    header("Location: login_page.php");
    exit();
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res_id = $_POST['res_id'] ?? null;
    $action = $_POST['action'] ?? null;
    $notes = $_POST['notes'] ?? '';
    
    if ($res_id && in_array($action, ['approve', 'reject'])) {
        try {
            $pdo->beginTransaction();
            
            if ($action === 'approve') {
                // Update reservation as approved
                $stmt = $pdo->prepare("
                    UPDATE reservations 
                    SET reservation_status = 'Approved', 
                        approved_at = NOW(),
                        approval_notes = ?,
                        processed_by = ?
                    WHERE res_id = ?
                ");
                $stmt->execute([$notes, $_SESSION['staff_id'], $res_id]);
                
                // Update associated payment as requiring approval
                $stmt = $pdo->prepare("
                    UPDATE payments 
                    SET payment_status = 'Pending',
                        approval_required = 1
                    WHERE res_id = ?
                ");
                $stmt->execute([$res_id]);
                
                $message = "Reservation approved successfully!";
                $message_type = "success";
            } else {
                // Reject reservation
                $stmt = $pdo->prepare("
                    UPDATE reservations 
                    SET reservation_status = 'Rejected', 
                        approved_at = NOW(),
                        approval_notes = ?,
                        processed_by = ?
                    WHERE res_id = ?
                ");
                $stmt->execute([$notes, $_SESSION['staff_id'], $res_id]);
                
                // Update payment status to rejected
                $stmt = $pdo->prepare("
                    UPDATE payments 
                    SET payment_status = 'Unpaid'
                    WHERE res_id = ?
                ");
                $stmt->execute([$res_id]);
                
                $message = "Reservation rejected.";
                $message_type = "warning";
            }
            
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Fetch pending reservations
try {
    $stmt = $pdo->query("
        SELECT r.*, c.fullname, c.contact_number, a.room_type, a.price_per_night,
               COUNT(bs.booking_service_id) as service_count,
               GROUP_CONCAT(s.service_name) as services
        FROM reservations r
        JOIN customers c ON r.customer_id = c.customer_id
        JOIN accommodations a ON r.room_id = a.room_id
        LEFT JOIN booking_services bs ON r.res_id = bs.res_id
        LEFT JOIN services s ON bs.service_id = s.service_id
        WHERE r.reservation_status IN ('Pending', 'Approved')
        GROUP BY r.res_id
        ORDER BY r.created_at DESC
    ");
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Fetch stats
$stats = [
    'pending' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_status = 'Pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_status = 'Approved'")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(total_cost), 0) FROM reservations WHERE reservation_status = 'Approved'")->fetchColumn(),
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Management | Nana's Place</title>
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

        .reservation-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            background: white;
            margin-bottom: 15px;
            border-left: 5px solid #e0e7ff;
        }

        .reservation-card.pending {
            border-left-color: #ffc107;
        }

        .reservation-card.approved {
            border-left-color: #00d4ff;
        }

        .reservation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .reservation-header {
            background: linear-gradient(135deg, #f5f7fa, #e0e7ff);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .reservation-body {
            padding: 20px;
        }

        .badge-status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-pending {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: white;
        }

        .badge-approved {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            color: white;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }

        .info-item {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #00d4ff;
        }

        .info-label {
            font-size: 0.8rem;
            color: #999;
            text-transform: uppercase;
            font-weight: 700;
        }

        .info-value {
            font-weight: 700;
            color: #333;
            margin-top: 4px;
        }

        .modal-header {
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%);
            border: none;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .btn-approve {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            border: none;
            color: white;
            font-weight: 700;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
            color: white;
        }

        .btn-reject {
            background: #dc3545;
            border: none;
            color: white;
            font-weight: 700;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-reject:hover {
            background: #c82333;
            transform: translateY(-2px);
            color: white;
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
        <li class="nav-item"><a class="nav-link active" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link" href="current_guests.php"><i class="fas fa-users me-2"></i> Current Guests</a></li>
        <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <?php if (isset($message)): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">
            <i class="fas fa-calendar-check me-2 text-primary"></i> Reservation Management
        </h2>
        <div class="text-muted"><?= date('F d, Y') ?></div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #ff9800); color: white; border-radius: 12px;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">PENDING APPROVALS</h6>
                        <h3 class="fw-bold mb-0"><?= $stats['pending'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #00d4ff, #00a8e8); color: white; border-radius: 12px;">
                        <i class="fas fa-check"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">APPROVED BOOKINGS</h6>
                        <h3 class="fw-bold mb-0"><?= $stats['approved'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #00c853, #00a850); color: white; border-radius: 12px;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <h6 class="text-muted small mb-1">APPROVED REVENUE</h6>
                        <h3 class="fw-bold mb-0">₱<?= number_format($stats['total_revenue'], 0) ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reservations List -->
    <div>
        <h5 class="fw-bold mb-3"><i class="fas fa-list me-2 text-primary"></i> All Reservations</h5>
        
        <?php if (empty($reservations)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                <p class="mb-0">No reservations to manage.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reservations as $res): ?>
                <div class="reservation-card <?= strtolower($res['reservation_status']) ?>">
                    <div class="reservation-header">
                        <div>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($res['fullname']) ?></h6>
                            <small class="text-muted"><?= htmlspecialchars($res['room_type']) ?></small>
                        </div>
                        <span class="badge-status badge-<?= strtolower(str_replace('-', '', $res['reservation_status'])) ?>">
                            <?= $res['reservation_status'] ?>
                        </span>
                    </div>

                    <div class="reservation-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-phone me-1"></i> Contact</div>
                                <div class="info-value"><?= htmlspecialchars($res['contact_number']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-in</div>
                                <div class="info-value"><?= date('M d, Y', strtotime($res['check_in'])) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-out</div>
                                <div class="info-value"><?= date('M d, Y', strtotime($res['check_out'])) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-moon me-1"></i> Duration</div>
                                <div class="info-value">
                                    <?php 
                                    $nights = (new DateTime($res['check_out']))->diff(new DateTime($res['check_in']))->days;
                                    echo $nights . ' night' . ($nights !== 1 ? 's' : '');
                                    ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-wallet me-1"></i> Total Cost</div>
                                <div class="info-value">₱<?= number_format($res['total_cost'], 2) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-concierge-bell me-1"></i> Services</div>
                                <div class="info-value"><?= $res['service_count'] > 0 ? $res['service_count'] . ' added' : 'None' ?></div>
                            </div>
                        </div>

                        <?php if ($res['service_count'] > 0 && $res['services']): ?>
                            <div class="mb-3">
                                <small class="text-muted"><strong>Services:</strong> <?= htmlspecialchars($res['services']) ?></small>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-3 flex-wrap">
                            <?php if ($res['reservation_status'] === 'Pending'): ?>
                                <button class="btn btn-approve btn-sm" data-bs-toggle="modal" data-bs-target="#approvalModal<?= $res['res_id'] ?>">
                                    <i class="fas fa-check-circle me-1"></i> Approve
                                </button>
                                <button class="btn btn-reject btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $res['res_id'] ?>">
                                    <i class="fas fa-times-circle me-1"></i> Reject
                                </button>
                            <?php elseif ($res['reservation_status'] === 'Approved'): ?>
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Approved</span>
                            <?php endif; ?>
                            <a href="view_booking_details.php?id=<?= $res['res_id'] ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Approval Modal -->
                <div class="modal fade" id="approvalModal<?= $res['res_id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header text-white">
                                <h5 class="modal-title">Approve Reservation</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <div class="modal-body">
                                    <p class="mb-3">Approve this reservation for <strong><?= htmlspecialchars($res['fullname']) ?></strong>?</p>
                                    <div class="mb-3">
                                        <label class="form-label">Approval Notes (Optional)</label>
                                        <textarea name="notes" class="form-control" rows="3" placeholder="Add any notes..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-approve">Approve Reservation</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Reject Modal -->
                <div class="modal fade" id="rejectModal<?= $res['res_id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header text-white">
                                <h5 class="modal-title">Reject Reservation</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <div class="modal-body">
                                    <p class="mb-3 text-danger"><i class="fas fa-exclamation-circle me-2"></i> You are about to reject this reservation.</p>
                                    <div class="mb-3">
                                        <label class="form-label">Rejection Reason</label>
                                        <textarea name="notes" class="form-control" rows="3" placeholder="Please provide a reason..." required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-reject">Reject Reservation</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
