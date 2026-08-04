<?php
session_start();
require 'db.php';

// Security Check: Only Admin can manage services
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: admin_panel.php");
    exit();
}

// Handle Add Service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $service_name = $_POST['service_name'] ?? '';
        $service_category = $_POST['service_category'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $status = $_POST['status'] ?? 'Available';

        if ($service_name && $service_category && $price > 0) {
            $stmt = $pdo->prepare("INSERT INTO services (service_name, service_category, description, price, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$service_name, $service_category, $description, $price, $status]);
            $success_msg = "✅ Service added successfully!";
        } else {
            $error_msg = "⚠️ Please fill in all required fields!";
        }
    } elseif ($_POST['action'] === 'edit') {
        $service_id = $_POST['service_id'] ?? 0;
        $service_name = $_POST['service_name'] ?? '';
        $service_category = $_POST['service_category'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $status = $_POST['status'] ?? 'Available';

        if ($service_id && $service_name && $price > 0) {
            $stmt = $pdo->prepare("UPDATE services SET service_name = ?, service_category = ?, description = ?, price = ?, status = ? WHERE service_id = ?");
            $stmt->execute([$service_name, $service_category, $description, $price, $status, $service_id]);
            $success_msg = "✅ Service updated successfully!";
        } else {
            $error_msg = "⚠️ Please fill in all required fields!";
        }
    } elseif ($_POST['action'] === 'delete') {
        $service_id = $_POST['service_id'] ?? 0;
        if ($service_id) {
            $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
            $stmt->execute([$service_id]);
            $success_msg = "✅ Service deleted successfully!";
        }
    }
}

// Fetch all services
$stmt = $pdo->query("SELECT * FROM services ORDER BY service_category, service_name");
$services = $stmt->fetchAll();

// Group services by category
$services_by_category = [];
foreach ($services as $service) {
    $services_by_category[$service['service_category']][] = $service;
}

$edit_service = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_service = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; transition: 0.3s; overflow-y: auto; }
        .main-content { margin-left: 250px; padding: 40px; }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
            background: white;
        }
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        .service-card {
            border: 2px solid #e0e7ff;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
            background: white;
        }
        .service-card:hover {
            border-color: #00d4ff;
            box-shadow: 0 5px 15px rgba(0,212,255,0.2);
            transform: translateY(-2px);
        }
        .category-badge {
            display: inline-block;
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        .price-tag {
            font-size: 1.5rem;
            font-weight: 700;
            color: #00d4ff;
        }
        .btn-edit, .btn-delete {
            border-radius: 8px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        .btn-edit:hover { transform: scale(1.05); }
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .modal-header {
            background: #03045e;
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .form-control, .form-select {
            border: 2px solid #e0e7ff;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #00d4ff;
            box-shadow: 0 0 10px rgba(0,212,255,0.2);
        }
        .alert {
            border-radius: 12px;
            border: none;
            animation: slideInDown 0.3s ease;
        }
        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header-box {
            background: #03045e;
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="text-center mb-3">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2" onerror="this.src='https://via.placeholder.com/60'">
        <h5 class="fw-bold mb-1">NANA'S ADMIN</h5>
        <span class="badge bg-info small"><?= $_SESSION['role'] ?></span>
    </div>
    
    <hr>
    
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        
        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link active" href="manage_services.php"><i class="fas fa-concierge-bell me-2"></i> Services</a></li>
        <li class="nav-item"><a class="nav-link" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Staff</a></li>
            <li class="nav-item"><a class="nav-link" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue</a></li>
        <?php endif; ?>
        
        <li class="nav-item mt-4 mb-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="header-box">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="fas fa-concierge-bell me-2"></i> Service Management
                </h2>
                <p class="small opacity-75">Add, edit, or remove resort services</p>
            </div>
            <button class="btn btn-light btn-lg rounded-circle" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                <i class="fas fa-plus fw-bold"></i>
            </button>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $success_msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $error_msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Services by Category -->
    <?php foreach ($services_by_category as $category => $category_services): ?>
    <div class="mb-5">
        <span class="category-badge">
            <i class="fas fa-tag me-2"></i><?= htmlspecialchars($category) ?>
        </span>
        <div class="row g-3">
            <?php foreach ($category_services as $service): ?>
            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="flex-grow-1">
                            <h5 class="fw-bold mb-1"><?= htmlspecialchars($service['service_name']) ?></h5>
                            <p class="small text-muted mb-2"><?= htmlspecialchars(substr($service['description'], 0, 50)) ?>...</p>
                        </div>
                        <span class="badge <?= $service['status'] === 'Available' ? 'bg-success' : 'bg-secondary' ?> ms-2">
                            <?= $service['status'] ?>
                        </span>
                    </div>
                    <div class="price-tag mb-3">₱<?= number_format($service['price'], 2) ?></div>
                    <div class="d-flex gap-2">
                        <a href="?edit=<?= $service['service_id'] ?>" class="btn btn-outline-primary btn-sm btn-edit flex-grow-1">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this service?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="service_id" value="<?= $service['service_id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm btn-delete">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add/Edit Service Modal -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus-circle me-2"></i><?= $edit_service ? 'Edit Service' : 'Add New Service' ?>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="<?= $edit_service ? 'edit' : 'add' ?>">
                    <?php if ($edit_service): ?>
                    <input type="hidden" name="service_id" value="<?= $edit_service['service_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="service_name" class="form-control" value="<?= $edit_service['service_name'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                        <select name="service_category" class="form-select" required>
                            <option value="">Select Category</option>
                            <option value="Dining" <?= ($edit_service['service_category'] ?? '') === 'Dining' ? 'selected' : '' ?>>Dining</option>
                            <option value="Recreation" <?= ($edit_service['service_category'] ?? '') === 'Recreation' ? 'selected' : '' ?>>Recreation</option>
                            <option value="Wellness" <?= ($edit_service['service_category'] ?? '') === 'Wellness' ? 'selected' : '' ?>>Wellness</option>
                            <option value="Accommodation" <?= ($edit_service['service_category'] ?? '') === 'Accommodation' ? 'selected' : '' ?>>Accommodation</option>
                            <option value="Other" <?= ($edit_service['service_category'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brief description"><?= $edit_service['description'] ?? '' ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Price (₱) <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" step="0.01" value="<?= $edit_service['price'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="Available" <?= ($edit_service['status'] ?? 'Available') === 'Available' ? 'selected' : '' ?>>Available</option>
                            <option value="Unavailable" <?= ($edit_service['status'] ?? '') === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i><?= $edit_service ? 'Update Service' : 'Add Service' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-open modal if editing
    <?php if ($edit_service): ?>
    const modal = new bootstrap.Modal(document.getElementById('addServiceModal'));
    modal.show();
    <?php endif; ?>
</script>

</body>
</html>