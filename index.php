<?php
session_start();
require 'db.php';

// 1. Fetch AVAILABLE rooms/cottages
try {
    $stmt = $pdo->query("SELECT * FROM accommodations WHERE status = 'Available' ORDER BY room_id DESC");
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_msg = "System is updating. Please try again later.";
}

// 2. Fetch REVIEWS for the Guestbook section
try {
    $rev_stmt = $pdo->query("SELECT r.*, c.fullname FROM reviews r 
                             JOIN customers c ON r.customer_id = c.customer_id 
                             ORDER BY r.created_at DESC LIMIT 6");
    $reviews = $rev_stmt->fetchAll();
} catch (PDOException $e) {
    $reviews = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nana's Place | Resort Reservation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            scroll-behavior: smooth;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%) !important;
            padding: 15px 0;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.6s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .navbar-brand img {
            transition: transform 0.3s ease;
        }

        .navbar-brand img:hover {
            transform: rotate(10deg) scale(1.1);
        }

        .hero-section {
            background: linear-gradient(135deg, rgba(3, 4, 94, 0.7), rgba(0, 64, 163, 0.7)), url('backpic.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 150px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at top right, rgba(0, 212, 255, 0.1), transparent);
            pointer-events: none;
        }

        .hero-section h1 {
            animation: fadeInUp 0.8s ease-out;
            font-size: 3.5rem;
            font-weight: 900;
            letter-spacing: 2px;
        }

        .hero-section p {
            animation: fadeInUp 1s ease-out 0.2s both;
            font-size: 1.3rem;
        }

        .btn-explore {
            animation: fadeInUp 1.2s ease-out 0.4s both;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 10px 30px rgba(0, 150, 255, 0.3);
            border: none;
        }

        .btn-explore:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 150, 255, 0.5);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .room-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            background: white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
            animation: scaleIn 0.6s ease-out;
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .room-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 150, 255, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            border-radius: 20px;
        }

        .room-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }

        .room-card:hover::before {
            opacity: 1;
        }

        .room-img {
            height: 230px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .room-card:hover .room-img {
            transform: scale(1.08);
        }

        .badge-available {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            color: white;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            z-index: 10;
            box-shadow: 0 4px 15px rgba(0, 212, 255, 0.3);
        }

        /* Star Rating CSS */
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 5px;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            transition: all 0.2s ease;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .star-rating label:hover,
        .star-rating label:hover~label,
        .star-rating input:checked~label {
            color: #ffc107;
            transform: scale(1.2);
            text-shadow: 0 0 10px rgba(255, 193, 7, 0.5);
        }

        .review-list {
            animation: slideInLeft 0.6s ease-out 0.3s both;
        }

        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        footer {
            background: linear-gradient(135deg, #020122 0%, #03045e 100%);
            color: rgba(255, 255, 255, 0.7);
            box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.1);
        }

        .pulse-btn {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(0, 212, 255, 0.7); }
            50% { box-shadow: 0 0 0 10px rgba(0, 212, 255, 0); }
        }

        .section-title {
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, transparent, #00d4ff, transparent);
            border-radius: 2px;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
                <img src="logo n.jpg" width="40" class="rounded-circle me-2 border border-2 border-info" onerror="this.src='https://via.placeholder.com/45'">
                NANA'S PLACE
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link px-3" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#rooms">Rooms</a></li>

                    <?php if (isset($_SESSION['role'])): ?>
                        <?php if ($_SESSION['role'] == 'customer'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-warning px-3" href="customer_dashboard.php">My Bookings</a>
                            </li>
                        <?php elseif ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'staff'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-info px-3" href="dashboard.php">Staff Panel</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-outline-light rounded-pill px-4" href="logout.php">Logout</a>
                        </li>

                    <?php else: ?>
                        <li class="nav-item ms-lg-3">
                            <a href="login_page.php" class="btn btn-light rounded-pill px-4 text-primary fw-bold">
                                <i class="fas fa-sign-in-alt me-1"></i> Sign In
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
    </nav>

    <header class="hero-section">
        <div class="container">
            <h1 class="display-3 fw-bold mb-3">Escape to Paradise</h1>
            <p class="fs-5 mb-5 opacity-75">Experience the serene beauty of Nana's Place Resort.</p>
            <a href="#rooms" class="btn btn-info btn-lg rounded-pill px-5 fw-bold text-white shadow">Explore Now</a>
        </div>
    </header>

    <main class="container py-5" id="rooms">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark section-title" style="font-size: 2.5rem; letter-spacing: 1px;">Our Accommodations</h2>
            <p class="text-muted mt-4">Choose from our exquisite range of rooms and cottages</p>
        </div>

        <div class="row g-4">
            <?php foreach ($rooms as $room): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="room-card">
                        <div style="position: relative;">
                            <img src="uploads/<?= $room['image_path'] ?: 'logo n.jpg' ?>" class="room-img w-100" onerror="this.src='logo n.jpg'">
                            <span class="badge-available">Available</span>
                        </div>
                        <div class="p-4 d-flex flex-column" style="min-height: 220px;">
                            <h5 class="fw-bold mb-1" style="color: #03045e; font-size: 1.3rem;"><?= htmlspecialchars($room['room_type']) ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars(substr($room['description'], 0, 70)) ?>...</p>
                            <div class="mt-auto d-flex justify-content-between align-items-center border-top pt-3">
                                <div>
                                    <div class="fw-bold text-primary fs-5">₱<?= number_format($room['price_per_night'], 2) ?></div>
                                </div>
                                <a href="booking_form_new.php?id=<?= $room['room_id'] ?>" class="btn btn-dark btn-sm px-4 rounded-pill" style="background: linear-gradient(135deg, #03045e, #0040a3); border: none; transition: all 0.3s ease;">Book Now</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <hr class="container opacity-25">

    <section class="container py-5" id="feedback">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card border-0 shadow-lg rounded-4" style="background: white; overflow: hidden; animation: slideInUp 0.8s ease-out;">
                    <div class="card-body p-5">
                        <h4 class="fw-bold text-center mb-4" style="color: #03045e; font-size: 1.8rem;">✨ Guest Reviews</h4>

                        <?php if (isset($_SESSION['customer_id'])): ?>
                            <form action="submit_review.php" method="POST" class="bg-light p-4 rounded-3 mb-4 border-0" style="background: linear-gradient(135deg, #f5f7fa, #e0e7ff) !important;">
                                <label class="small fw-bold text-muted mb-2" style="letter-spacing: 1px;">⭐ RATE US</label>
                                <div class="star-rating mb-3">
                                    <input type="radio" id="5-stars" name="rating" value="5" required /><label for="5-stars">&#9733;</label>
                                    <input type="radio" id="4-stars" name="rating" value="4" /><label for="4-stars">&#9733;</label>
                                    <input type="radio" id="3-stars" name="rating" value="3" /><label for="3-stars">&#9733;</label>
                                    <input type="radio" id="2-stars" name="rating" value="2" /><label for="2-stars">&#9733;</label>
                                    <input type="radio" id="1-star" name="rating" value="1" /><label for="1-star">&#9733;</label>
                                </div>
                                <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Tell us about your stay..." required style="border-radius: 10px; border: 2px solid #e0e7ff;"></textarea>
                                <button type="submit" class="btn btn-sm px-4 rounded-pill w-100 fw-bold" style="background: linear-gradient(135deg, #00d4ff, #00a8e8); border: none; color: white; transition: all 0.3s ease;">Post Review</button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-light text-center border mb-4" style="background: linear-gradient(135deg, #f0faff, #e0f7ff); border-radius: 10px;">
                                <small class="text-muted">Please <a href="login_page.php" class="fw-bold text-primary text-decoration-none">Login</a> to share your experience.</small>
                            </div>
                        <?php endif; ?>

                        <div class="review-list" style="max-height: 350px; overflow-y: auto;">
                            <?php if ($reviews): foreach ($reviews as $rev): ?>
                                    <div class="mb-3 pb-3 border-bottom" style="border-bottom: 2px solid #f0f0f0 !important; transition: all 0.3s ease;">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold small" style="color: #03045e;">👤 <?= htmlspecialchars($rev['fullname']) ?></span>
                                            <span class="text-warning small" style="font-size: 0.9rem; letter-spacing: 2px;"><?= str_repeat('⭐', $rev['rating']) ?></span>
                                        </div>
                                        <p class="small text-muted mb-0 fst-italic">"<?= htmlspecialchars($rev['comment']) ?>"</p>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <p class="text-center text-muted small" style="padding: 20px;">No reviews yet. Be the first to share your experience!</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @keyframes slideInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    <footer class="py-5 mt-5">
        <div class="container text-center">
            <p class="mb-1">&copy; <?= date('Y') ?> Nana's Place Resort. All Rights Reserved.</p>
            <p class="small text-white-50">Capstone Project - BSIS Student I-TECH College</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>