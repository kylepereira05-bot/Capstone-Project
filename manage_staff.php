<?php
require 'auth_check.php';
require 'db.php';        

if ($_SESSION['role'] !== 'Admin') {
    header("Location: admin_panel.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_staff'])) {
    $fullname = $_POST['fullname'];
    $user_name = $_POST['user_name'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); 
    $role = $_POST['role'];

    $sql = "INSERT INTO staff (fullname, user_name, password, role, status, is_active) 
            VALUES (?, ?, ?, ?, 'Active', 1)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$fullname, $user_name, $password, $role])) {
        header("Location: manage_staff.php?msg=added");
        exit();
    } else {
        $error_msg = "Error adding staff member.";
    }
}

$staff_list = $pdo->query("SELECT * FROM staff ORDER BY role ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management | Nana's Place</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        
        /* Fixed Sidebar Alignment Layout */
        .sidebar { height: 100vh; background: #03045e; color: white; padding: 20px; position: fixed; width: 250px; left: 0; top: 0; z-index: 1000; overflow-y: auto; }
        .main-content { margin-left: 250px; padding: 40px; min-height: 100vh; }
        .nav-link { color: rgba(255,255,255,0.7); border-radius: 8px; margin-bottom: 5px; font-size: 0.9rem; padding: 10px 15px; transition: all 0.2s; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        
        /* Modern Minimalist Cards */
        .panel-card { border: none; border-radius: 16px; background: white; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04); overflow: hidden; }
        .panel-card-header { background: #fff; border-bottom: 1px solid #edf2f7; padding: 20px 24px; font-weight: 600; font-size: 1.1rem; color: #03045e; }
        
        /* Form Inputs */
        .form-control, .form-select { border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 10px; font-size: 0.9rem; transition: all 0.2s; background-color: #f8fafc; }
        .form-control:focus, .form-select:focus { background-color: #fff; border-color: #03045e; box-shadow: 0 0 0 3px rgba(3, 4, 94, 0.1); }
        
        /* Input Group Adjustments for Show Password Icon */
        .input-group .form-control { border-top-right-radius: 0; border-bottom-right-radius: 0; }
        .input-group .btn { border: 1px solid #e2e8f0; border-left: none; background-color: #f8fafc; border-top-right-radius: 10px; border-bottom-right-radius: 10px; color: #64748b; transition: all 0.2s; }
        .input-group .form-control:focus + .btn { background-color: #fff; border-color: #03045e; }
        
        /* Buttons */
        .btn-custom-primary { background: #03045e; color: white; border: none; font-weight: 500; border-radius: 10px; padding: 11px; transition: all 0.2s; }
        .btn-custom-primary:hover { background: #020340; color: white; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(3, 4, 94, 0.15); }
        
        /* Table Styling */
        .table { margin-bottom: 0; }
        .table thead th { background-color: #f8fafc; color: #64748b; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 16px 24px; border-bottom: 1px solid #edf2f7; }
        .table tbody td { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; color: #334155; font-size: 0.9rem; }
        .table tbody tr:hover { background-color: #f8fafc; }

        /* Smooth UI Badges */
        .badge-role { display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .badge-admin { background-color: #fee2e2; color: #991b1b; }
        .badge-staff { background-color: #e0f2fe; color: #0369a1; }
        
        .badge-status { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 50px; font-size: 0.75rem; font-weight: 500; }
        .status-active { background-color: #dcfce7; color: #166534; }
        .status-inactive { background-color: #f1f5f9; color: #475569; }
        .status-dot { width: 6px; height: 6px; border-radius: 50px; background-color: currentColor; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="text-center mb-4">
        <img src="logo n.jpg" width="60" height="60" class="rounded-circle border mb-2">
        <h5 class="fw-bold m-0">NANA'S ADMIN</h5>
        <span class="badge bg-info mt-1 px-2.5 py-1 small" style="font-size: 0.7rem; letter-spacing: 0.5px;"><?= $_SESSION['role'] ?></span>
    </div>
    <hr class="opacity-20">
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_rooms.php"><i class="fas fa-bed me-2"></i> Accommodations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_reservations.php"><i class="fas fa-calendar-check me-2"></i> Reservations</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_services.php"><i class="fas fa-concierge-bell me-2"></i> Services</a></li>
        <li class="nav-item"><a class="nav-link" href="customer_list.php"><i class="fas fa-users me-2"></i> Guests</a></li>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <li class="nav-item"><a class="nav-link active" href="manage_staff.php"><i class="fas fa-users-cog me-2"></i> Staff</a></li>
            <li class="nav-item"><a class="nav-link" href="revenue_report.php"><i class="fas fa-file-invoice-dollar me-2"></i> Revenue</a></li>
        <?php endif; ?>
        
        <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold m-0" style="color: #03045e;">Staff Management</h2>
            <p class="text-muted small mb-0">Manage system operators and permission roles</p>
        </div>
        <div class="text-muted fw-medium bg-white px-3 py-2 rounded-3 shadow-sm small"><i class="far fa-calendar-alt me-2 text-primary"></i><?= date('F d, Y') ?></div>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> New staff member registered successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Register Form -->
        <div class="col-xl-4 col-lg-5">
            <div class="card panel-card shadow-sm">
                <div class="panel-card-header">
                    <i class="fas fa-user-plus me-2 text-primary"></i>Register Profile
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Full Name</label>
                            <input type="text" name="fullname" class="form-control" placeholder="e.g. John Doe" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Username</label>
                            <input type="text" name="user_name" class="form-control" placeholder="e.g. jdoe_nanas" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">System Password</label>
                            <!-- Password Toggle Input Group -->
                            <div class="input-group">
                                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-secondary">Role Assignment</label>
                            <select name="role" class="form-select">
                                <option value="Staff">Staff Tier Access</option>
                                <option value="Admin">Full Executive Admin</option>
                            </select>
                        </div>
                        <button type="submit" name="add_staff" class="btn btn-custom-primary w-100">
                            <i class="fas fa-save me-2"></i>Save Account Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Directory Grid -->
        <div class="col-xl-8 col-lg-7">
            <div class="card panel-card shadow-sm">
                <div class="panel-card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-users-cog me-2 text-primary"></i>Active Profiles</span>
                    <span class="badge bg-light text-dark border px-2.5 py-1.5 rounded-3 fw-medium small" style="font-size: 0.75rem;"><?= count($staff_list) ?> Total</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff_list as $s): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($s['fullname']) ?></td>
                                    <td><span class="font-monospace text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($s['user_name']) ?></span></td>
                                    <td>
                                        <span class="badge-role <?= $s['role'] == 'Admin' ? 'badge-admin' : 'badge-staff' ?>">
                                            <i class="fas <?= $s['role'] == 'Admin' ? 'fa-shield-alt' : 'fa-user' ?> small"></i>
                                            <?= $s['role'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= $s['status'] == 'Active' ? 'status-active' : 'status-inactive' ?>">
                                            <span class="status-dot"></span>
                                            <?= $s['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <a href="reset_password.php?id=<?= $s['staff_id'] ?>" class="btn btn-sm btn-light border text-warning p-2" style="border-radius: 8px;" title="Reset Password">
                                                <i class="fas fa-key fa-fw"></i>
                                            </a>
                                            
                                            <?php if ($s['staff_id'] != $_SESSION['staff_id']): ?>
                                                <a href="delete_staff.php?id=<?= $s['staff_id'] ?>" 
                                                   class="btn btn-sm btn-light border text-danger p-2" style="border-radius: 8px;"
                                                   onclick="return confirm('Permanently remove this access profile record?')"
                                                   title="Delete Account">
                                                   <i class="fas fa-trash-alt fa-fw"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-light border p-2 text-muted opacity-50" style="border-radius: 8px;" disabled title="Current Session Profile">
                                                    <i class="fas fa-lock fa-fw"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script to handle password visibility toggle -->
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const passwordInput = document.getElementById('passwordInput');
    const toggleIcon = document.getElementById('toggleIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
});
</script>
</body>
</html>