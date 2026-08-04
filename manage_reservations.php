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
                $stmt->execute([$notes, $_SESSION['staff_id'], $res_id]); // Fixed: Added $ to $notes
                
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
                $stmt->execute([$notes, $_SESSION['staff_id'], $res_id]); // Fixed: Added $ to $notes
                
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

// Fetch reservations (Cleaned query filter to show records cleanly)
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
        GROUP BY r.res_id
        ORDER BY r.created_at DESC
    ");
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Fetch stats - Case sensitivity checking using LOWER()
$stats = [
    'pending' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE LOWER(reservation_status) = 'pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE LOWER(reservation_status) = 'approved'")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(total_cost), 0) FROM reservations WHERE LOWER(reservation_status) = 'approved'")->fetchColumn(),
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
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; overflow-y: auto; }
        .main-content { margin-left: 250px; padding: 40px; }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        .stat-card { border: none; border-radius: 15px; background: white; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08); transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .stat-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; }
        .reservation-card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08); transition: all 0.3s ease; overflow: hidden; background: white; margin-bottom: 15px; border-left: 5px solid #dee2e6; }
        
        .reservation-card.pending { border-left-color: #ffc107; }
        .reservation-card.approved { border-left-color: #198754; }
        .reservation-card.rejected { border-left-color: #dc3545; }
        
        .reservation-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12); }
        .reservation-header { background: #f8f9fa; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #edf2f7; }
        .reservation-body { padding: 20px; }
        .badge-status { display: inline-block; padding: 6px 14px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        
        .badge-pending { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .badge-approved { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
        .badge-rejected { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 15px 0; }
        .info-item { background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #0dcaf0; }
        .info-label { font-size: 0.8rem; color: #6c757d; text-transform: uppercase; font-weight: 700; }
        .info-value { font-weight: 700; color: #212529; margin-top: 4px; }
        
        .modal-header { background: #03045e; color: white; border: none; }
        .modal-header.bg-danger { background: #dc3545 !important; }
        .modal-header .btn-close { filter: brightness(0) invert(1); }
        .btn-approve { background: #0dcaf0; border: none; color: white; font-weight: 600; border-radius: 8px; }
        .btn-approve:hover { background: #0baccc; color: white; }
        .btn-reject { background: #dc3545; border: none; color: white; font-weight: 600; border-radius: 8px; }
        .btn-reject:hover { background: #bb2d3b; color: white; }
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
        <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link active" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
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
    <?php if (isset($message)): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-info-circle me-2"></i> <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold m-0">Reservation Management</h2>
        <div class="text-muted fw-semibold"><?= date('F d, Y') ?></div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning text-dark"><i class="fas fa-clock"></i></div>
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
                    <div class="stat-icon bg-info text-white"><i class="fas fa-check"></i></div>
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
                    <div class="stat-icon bg-success text-white"><i class="fas fa-wallet"></i></div>
                    <div>
                        <h6 class="text-muted small mb-1">APPROVED REVENUE</h6>
                        <h3 class="fw-bold mb-0">₱<?= number_format($stats['total_revenue'], 2) ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div>
        <h4 class="fw-bold mb-3">All Active Records</h4>
        
        <?php if (empty($reservations)): ?>
            <div class="alert alert-info text-center py-5 shadow-sm bg-white border-0 rounded-4">
                <i class="fas fa-inbox fa-3x mb-3 d-block text-muted opacity-50"></i>
                <h5>No Reservations Found</h5>
            </div>
        <?php else: ?>
            <?php foreach ($reservations as $res): ?>
                <?php 
                    $status_lower = strtolower($res['reservation_status']); 
                    $badge_class = 'badge-pending';
                    if ($status_lower === 'approved') $badge_class = 'badge-approved';
                    if ($status_lower === 'rejected') $badge_class = 'badge-rejected';
                ?>
                <div class="reservation-card <?= $status_lower ?>">
                    <div class="reservation-header">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($res['fullname']) ?></h6>
                            <small class="text-muted"><?= htmlspecialchars($res['room_type']) ?></small>
                        </div>
                        <span class="badge-status <?= $badge_class ?>">
                            <?= htmlspecialchars($res['reservation_status']) ?>
                        </span>
                    </div>

                    <div class="reservation-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-phone me-1"></i> Contact</div>
                                <div class="info-value small"><?= htmlspecialchars($res['contact_number']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-in</div>
                                <div class="info-value small"><?= date('M d, Y', strtotime($res['check_in'])) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-out</div>
                                <div class="info-value small"><?= date('M d, Y', strtotime($res['check_out'])) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-moon me-1 text-primary"></i> Duration</div>
                                <div class="info-value small">
                                    <?php 
                                    $nights = (new DateTime($res['check_out']))->diff(new DateTime($res['check_in']))->days;
                                    echo $nights . ' night' . ($nights !== 1 ? 's' : '');
                                    ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-money-bill-wave me-1 text-success"></i> Total Cost</div>
                                <div class="info-value small text-primary">₱<?= number_format($res['total_cost'], 2) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-concierge-bell me-1"></i> Services</div>
                                <div class="info-value small"><?= $res['service_count'] > 0 ? $res['service_count'] . ' items' : 'None' ?></div>
                            </div>
                        </div>

                        <?php if ($res['service_count'] > 0 && $res['services']): ?>
                            <div class="mb-3 px-2">
                                <small class="text-muted"><strong>Add-on Services:</strong> <?= htmlspecialchars($res['services']) ?></small>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-3 flex-wrap">
                            <?php if (strtolower($res['reservation_status']) === 'pending'): ?>
                                <button class="btn btn-approve btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#approvalModal<?= $res['res_id'] ?>">
                                    <i class="fas fa-check-circle me-1"></i> Approve
                                </button>
                                <button class="btn btn-reject btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $res['res_id'] ?>">
                                    <i class="fas fa-times-circle me-1"></i> Reject
                                </button>
                            <?php elseif (strtolower($res['reservation_status']) === 'approved'): ?>
                                <span class="badge bg-success py-2 px-3"><i class="fas fa-check-circle me-1"></i> Confirmed Record</span>
                            <?php else: ?>
                                <span class="badge bg-danger py-2 px-3"><i class="fas fa-times-circle me-1"></i> Rejected Record</span>
                            <?php endif; ?>
                            
                            <a href="view_booking_details.php?id=<?= $res['res_id'] ?>" class="btn btn-outline-secondary btn-sm px-3 shadow-sm ms-auto">
                                <i class="fas fa-eye me-1"></i> Details
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Approval Modal -->
                <div class="modal fade" id="approvalModal<?= $res['res_id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content border-0 rounded-3 overflow-hidden shadow">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold">Approve Action Module</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <div class="modal-body">
                                    <p>Approve booking record for <strong><?= htmlspecialchars($res['fullname']) ?></strong>?</p>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold text-muted">Internal Logs / Notes</label>
                                        <textarea name="notes" class="form-control form-control-sm" rows="3" placeholder="Add custom context notes..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light border-0">
                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-sm btn-approve px-3">Confirm Approval</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Rejection Modal -->
                <div class="modal fade" id="rejectModal<?= $res['res_id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content border-0 rounded-3 overflow-hidden shadow">
                            <div class="modal-header bg-danger">
                                <h5 class="modal-title fw-bold">Reject Action Module</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <div class="modal-body">
                                    <p class="text-danger fw-semibold"><i class="fas fa-exclamation-triangle me-1"></i> Reject processing for <strong><?= htmlspecialchars($res['fullname']) ?></strong>.</p>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold text-muted">Rejection Motive / Reason</label>
                                        <textarea name="notes" class="form-control form-control-sm" rows="3" placeholder="Provide system tracking reason..." required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light border-0">
                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-sm btn-reject px-3">Confirm Rejection</button>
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