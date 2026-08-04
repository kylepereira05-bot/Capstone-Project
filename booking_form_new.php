<?php
session_start();
require 'db.php';

// 1. Security Check: Redirect if not logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php?msg=Please login to book a room");
    exit();
}

// 2. Get single room or show all available rooms
$room_id = $_GET['id'] ?? null;
$preselect_room = null;

if ($room_id) {
    $stmt = $pdo->prepare("SELECT * FROM accommodations WHERE room_id = ? AND status = 'Available'");
    $stmt->execute([$room_id]);
    $preselect_room = $stmt->fetch();
}

// 3. Fetch all available rooms
$stmt = $pdo->query("SELECT * FROM accommodations WHERE status = 'Available' ORDER BY room_id");
$all_rooms = $stmt->fetchAll();

// 4. Fetch all services
$stmt = $pdo->query("SELECT * FROM services WHERE status = 'Available' ORDER BY service_category");
$services = $stmt->fetchAll();

// Group services by category
$services_by_category = [];
foreach ($services as $service) {
    $services_by_category[$service['service_category']][] = $service;
}

// 5. Date Configuration
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay | Nana's Place Resort</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <!-- Include SweetAlert2 for the custom popup notice -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }

        .booking-container {
            animation: slideIn 0.6s ease-out;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .booking-card {
            border-radius: 20px;
            border: none;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }

        .header-box {
            background: linear-gradient(135deg, #03045e 0%, #0040a3 100%);
            color: white;
            padding: 30px;
        }

        .section-header {
            color: #03045e;
            font-weight: 700;
            padding: 20px 0 15px 0;
            border-bottom: 2px solid #e0e7ff;
            margin-top: 25px;
        }

        .room-option {
            border: 2px solid #e0e7ff;
            border-radius: 12px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 10px;
            position: relative;
        }

        .room-option:hover {
            border-color: #00d4ff;
            background-color: #f0faff;
            transform: translateX(5px);
        }

        .room-option input[type="checkbox"]:checked ~ .room-content {
            color: #03045e;
        }

        .room-option input[type="checkbox"]:checked + * {
            color: #03045e;
        }

        .room-option input {
            display: none;
        }

        .room-option.selected {
            border-color: #00d4ff;
            background: linear-gradient(135deg, #f0faff, #e0f7ff);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.2);
        }

        .service-card {
            border: 2px solid #f0f0f0;
            border-radius: 12px;
            padding: 15px;
            transition: all 0.3s ease;
            background: white;
            position: relative;
            margin-bottom: 12px;
        }

        .service-card:hover {
            border-color: #00d4ff;
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.15);
            transform: translateY(-2px);
        }

        .service-card input[type="checkbox"] {
            position: absolute;
            cursor: pointer;
            width: 20px;
            height: 20px;
            top: 15px;
            right: 15px;
        }

        .service-card input[type="checkbox"]:checked {
            accent-color: #00d4ff;
        }

        .service-info {
            padding-right: 40px;
        }

        .service-price {
            color: #00a8e8;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .payment-option input { display: none; }
        .payment-box {
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        .payment-option input:checked + .payment-box {
            border-color: #00d4ff;
            background-color: #f0faff;
            color: #03045e;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 212, 255, 0.3);
        }

        .price-summary {
            background: linear-gradient(135deg, #f5f7fa, #e0e7ff);
            border: 2px solid #e0e7ff;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e7ff;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .btn-book {
            background: linear-gradient(135deg, #00d4ff, #00a8e8);
            border: none;
            color: white;
            border-radius: 10px;
            font-weight: 700;
            padding: 12px 30px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
        }

        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 212, 255, 0.5);
            color: white;
        }

        .quantity-input {
            width: 60px;
            border: 1px solid #e0e7ff;
            border-radius: 8px;
            padding: 5px;
            text-align: center;
        }

        .alert-info {
            background: linear-gradient(135deg, #f0faff, #e0f7ff);
            border: 2px solid #00d4ff;
            border-radius: 10px;
        }

        /* PayMongo payment option badge */
        .paymongo-badge {
            display: inline-block;
            background: linear-gradient(135deg, #0f4c75, #1b262c);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            letter-spacing: 0.5px;
            vertical-align: middle;
            margin-left: 4px;
        }

        .paymongo-info {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border: 2px solid #38bdf8;
            border-radius: 12px;
            padding: 18px 20px;
        }

        .paymongo-methods span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: white;
            border: 1px solid #e0e7ff;
            border-radius: 8px;
            padding: 5px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            margin: 3px;
        }
    </style>
</head>
<body>

<div class="container-lg py-5 booking-container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <?php if (isset($_GET['error']) && $_GET['error'] == 'already_booked'): ?>
                <div class="alert alert-danger border-0 mb-4 d-flex align-items-center">
                    <i class="fas fa-calendar-times me-3 fs-4"></i>
                    <div>
                        <strong>Date Conflict!</strong> Those dates are no longer available. Please choose different dates.
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] == 'booking_failed' && isset($_GET['msg'])): ?>
                <div class="alert alert-danger border-0 mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Booking Error:</strong> <?= htmlspecialchars($_GET['msg']) ?>
                </div>
            <?php endif; ?>

            <div class="card booking-card">
                <div class="header-box">
                    <h3 class="fw-bold mb-1">
                        <i class="fas fa-building me-2"></i> Book Your Perfect Stay
                    </h3>
                    <p class="small mb-0 opacity-75">Customize your reservation with rooms and services</p>
                </div>
                
                <div class="card-body p-4">
                    <form action="process_booking_new.php" method="POST" id="bookingForm">
                        
                        <!-- STEP 1: DATES -->
                        <div class="section-header">
                            <i class="fas fa-calendar-alt me-2 text-primary"></i> 1. Select Your Dates
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-in</label>
                                <input type="date" name="check_in" id="check_in" class="form-control" required min="<?= $today ?>" onchange="updateAvailability(); calculateTotal();">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-out</label>
                                <input type="date" name="check_out" id="check_out" class="form-control" required min="<?= $tomorrow ?>" onchange="updateAvailability(); calculateTotal();">
                            </div>
                        </div>

                        <!-- STEP 2: ROOMS -->
                        <div class="section-header">
                            <i class="fas fa-bed me-2 text-primary"></i> 2. Select Rooms
                        </div>
                        
                        <?php if (!empty($all_rooms)): ?>
                            <div id="roomsContainer">
                                <?php foreach ($all_rooms as $room): ?>
                                    <div class="room-option" onclick="toggleRoom(this)">
                                        <input type="checkbox" name="rooms[]" value="<?= $room['room_id'] ?>" class="room-checkbox">
                                        <div class="room-content ps-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($room['room_type']) ?></h6>
                                                    <p class="small text-muted mb-0"><?= htmlspecialchars(substr($room['description'], 0, 60)) ?>...</p>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fw-bold text-primary">₱<?= number_format($room['price_per_night'], 2) ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">No rooms available. Please try different dates.</div>
                        <?php endif; ?>

                        <!-- STEP 3: SERVICES -->
                        <div class="section-header">
                            <i class="fas fa-concierge-bell me-2 text-primary"></i> 3. Add Services (Optional)
                        </div>

                        <?php foreach ($services_by_category as $category => $category_services): ?>
                            <div class="mb-4">
                                <h6 class="fw-bold text-secondary mb-3">
                                    <i class="fas fa-<?= strtolower(substr($category, 0, 3)) ?>"></i>
                                    <?= htmlspecialchars($category) ?>
                                </h6>
                                <div class="ps-2">
                                    <?php foreach ($category_services as $service): ?>
                                        <div class="service-card">
                                            <input type="checkbox" name="services[]" value="<?= $service['service_id'] ?>" class="service-checkbox" onchange="calculateTotal();">
                                            <div class="service-info">
                                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($service['service_name']) ?></h6>
                                                <p class="small text-muted mb-2"><?= htmlspecialchars($service['description']) ?></p>
                                                <span class="service-price">₱<?= number_format($service['price'], 2) ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- STEP 4: PAYMENT METHOD -->
                        <div class="section-header">
                            <i class="fas fa-credit-card me-2 text-primary"></i> 4. Payment Method
                        </div>
                        <div class="row g-2 mb-4">

                            <!-- Walk-in -->
                            <div class="col-md-6">
                                <label class="payment-option w-100">
                                    <input type="radio" name="payment_method" value="Walk-in" checked
                                           onclick="selectPaymentMethod('walkin');">
                                    <div class="payment-box">
                                        <i class="fas fa-walking mb-2 d-block fs-4"></i>
                                        <span class="fw-bold">Walk-in Payment</span>
                                        <small class="d-block text-muted">Pay at the resort</small>
                                    </div>
                                </label>
                            </div>

                            <!-- PayMongo (online card/GCash/Maya) -->
                            <div class="col-md-6">
                                <label class="payment-option w-100">
                                    <input type="radio" name="payment_method" value="PayMongo"
                                           onclick="selectPaymentMethod('paymongo');">
                                    <div class="payment-box">
                                        <i class="fas fa-credit-card mb-2 d-block fs-4 text-primary"></i>
                                        <span class="fw-bold">
                                            Pay Online
                                            <span class="paymongo-badge">PayMongo</span>
                                        </span>
                                        <small class="d-block text-muted">Card, GCash, Maya &amp; more</small>
                                    </div>
                                </label>
                            </div>

                        </div>

                        <!-- PayMongo info panel -->
                        <div id="paymongo_section" style="display: none;" class="mb-4">
                            <div class="paymongo-info">
                                <h6 class="fw-bold mb-2">
                                    <i class="fas fa-shield-alt me-2 text-primary"></i>
                                    Secure Online Payment via PayMongo
                                </h6>
                                <p class="small text-muted mb-3">
                                    After clicking <strong>"Proceed to Payment"</strong> your booking will be saved
                                    and you'll be redirected to the PayMongo checkout page to complete your payment.
                                </p>
                                <div class="paymongo-methods mb-2">
                                    <span><i class="fas fa-credit-card text-primary"></i> Credit / Debit Card</span>
                                    <span><i class="fas fa-mobile-alt"></i> GCash</span>
                                    <span><i class="fas fa-wallet"></i> Maya</span>
                                    <span><i class="fas fa-hand-holding-usd"></i> GrabPay</span>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-lock me-1"></i>
                                    Your payment is secured and encrypted by PayMongo.
                                    Reservation is automatically approved upon successful payment.
                                </small>
                            </div>
                        </div>

                        <!-- PRICE SUMMARY -->
                        <div class="section-header">
                            <i class="fas fa-receipt me-2 text-primary"></i> 5. Price Summary
                        </div>
                        <div class="price-summary mb-4">
                            <div class="summary-item">
                                <span>Rooms (<span id="night_count">0</span> nights)</span>
                                <span id="room_total">₱0.00</span>
                            </div>
                            <div class="summary-item">
                                <span>Services</span>
                                <span id="service_total">₱0.00</span>
                            </div>
                            <div class="summary-item fw-bold" style="border-top: 2px solid #e0e7ff !important; padding-top: 12px; margin-top: 12px; font-size: 1.3rem;">
                                <span>Total Amount</span>
                                <span id="display_total">₱0.00</span>
                            </div>
                            <small class="d-block mt-3 text-muted" id="approval_note">
                                <i class="fas fa-info-circle me-1"></i> Your reservation will be pending until admin approval.
                            </small>
                        </div>

                        <div class="d-grid gap-2 mb-3">
                            <button type="submit" class="btn btn-book btn-lg" id="bookBtn" disabled>
                                <i class="fas fa-check-circle me-2"></i>
                                <span id="bookBtnText">Proceed to Reservation</span>
                            </button>
                        </div>

                        <div class="text-center">
                            <a href="index.php" class="text-muted small text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i> Back to Home
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // ------------------------------------------------------------------
    //  Payment method selection handler
    // ------------------------------------------------------------------
    function selectPaymentMethod(method) {
        document.getElementById('paymongo_section').style.display = 'none';

        const noteEl  = document.getElementById('approval_note');
        const btnText = document.getElementById('bookBtnText');

        if (method === 'walkin') {
            Swal.fire({
                title: '<strong>Walk-In Policy Notice</strong>',
                icon: 'warning',
                html: `
                    <div class="text-start px-2 py-1" style="font-family: 'Poppins', sans-serif; font-size: 0.95rem; line-height: 1.6;">
                        <p class="mb-2">Please take note of our walk-in payment policy:</p>
                        <div class="alert alert-danger d-flex align-items-center py-2 mb-0" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-triangle me-2 fs-5"></i>
                            <div>
                                <strong>Walk-in Policy requires a down payment of P300.</strong><br>
                                Our staff will contact you to verify your booking and to inform you of any updates or changes in the resort.<br>
                                If there are any updates or changes on our side, your <strong>P300 will be fully refunded</strong>.
                            </div>
                        </div>
                    </div>
                `,
                showCloseButton: true,
                confirmButtonText: '<i class="fas fa-thumbs-up me-2"></i> I Understand',
                confirmButtonColor: '#03045e',
                customClass: { popup: 'rounded-4 shadow-lg border-0' },
                buttonsStyling: true
            });
            noteEl.innerHTML  = '<i class="fas fa-info-circle me-1"></i> Your reservation will be pending until admin approval.';
            btnText.innerText = 'Proceed to Reservation';

        } else if (method === 'paymongo') {
            document.getElementById('paymongo_section').style.display = 'block';
            noteEl.innerHTML  = '<i class="fas fa-bolt me-1 text-primary"></i> You will be redirected to PayMongo checkout. Reservation is <strong>auto-approved</strong> after payment.';
            btnText.innerText = 'Proceed to Payment →';
        }

        calculateTotal();
    }

    function handleWalkInSelection() { selectPaymentMethod('walkin'); }
    function toggleQR(show) {}

    // Prevent duplicate proceed submissions
    document.getElementById('bookingForm').addEventListener('submit', function (event) {
        const btn = document.getElementById('bookBtn');

        if (btn.disabled) {
            event.preventDefault();
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
    });

    // ------------------------------------------------------------------
    //  Toggle room selection
    // ------------------------------------------------------------------
    function toggleRoom(element) {
        const checkbox = element.querySelector('.room-checkbox');
        if (checkbox) {
            checkbox.checked = !checkbox.checked;
            checkbox.checked
                ? element.classList.add('selected')
                : element.classList.remove('selected');
            calculateTotal();
        }
    }

    // ------------------------------------------------------------------
    //  Calculate total price
    // ------------------------------------------------------------------
    function calculateTotal() {
        const checkIn  = document.getElementById('check_in').value;
        const checkOut = document.getElementById('check_out').value;
        const bookBtn  = document.getElementById('bookBtn');

        // Always disable first — only re-enable if all conditions pass
        bookBtn.disabled = true;

        if (!checkIn || !checkOut) return;

        const start = new Date(checkIn);
        const end   = new Date(checkOut);

        if (end <= start) return;

        const nights = Math.ceil(Math.abs(end - start) / (1000 * 60 * 60 * 24));
        document.getElementById('night_count').innerText = nights;

        // Selected rooms
        const roomCheckboxes = document.querySelectorAll('.room-checkbox:checked');

        if (roomCheckboxes.length === 0) {
            document.getElementById('room_total').innerText    = '₱0.00';
            document.getElementById('service_total').innerText = '₱0.00';
            document.getElementById('display_total').innerText = '₱0.00';
            return;
        }

        // Parse price — strip everything except digits and decimal point
        function parsePrice(text) {
            return parseFloat(text.replace(/[^\d.]/g, '')) || 0;
        }

        let roomTotal = 0;
        roomCheckboxes.forEach(checkbox => {
            const roomOption = checkbox.closest('.room-option');
            // Look for the price element — it has class fw-bold and text-primary
            const priceEl = roomOption.querySelector('.fw-bold.text-primary');
            if (priceEl) {
                roomTotal += parsePrice(priceEl.innerText) * nights;
            }
        });

        // Selected services
        let serviceTotal = 0;
        document.querySelectorAll('.service-checkbox:checked').forEach(checkbox => {
            const serviceCard = checkbox.closest('.service-card');
            const priceEl = serviceCard.querySelector('.service-price');
            if (priceEl) {
                serviceTotal += parsePrice(priceEl.innerText);
            }
        });

        const total = roomTotal + serviceTotal;

        // Must have a valid positive total
        if (total <= 0) return;

        const fmt = v => '₱' + v.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});

        document.getElementById('room_total').innerText    = fmt(roomTotal);
        document.getElementById('service_total').innerText = fmt(serviceTotal);
        document.getElementById('display_total').innerText = fmt(total);

        // All good — enable the button
        bookBtn.disabled = false;
    }

    // Placeholder for future AJAX availability check
    function updateAvailability() {}

    // Pre-select room if passed via URL
    <?php if ($preselect_room): ?>
        window.addEventListener('load', function() {
            const checkbox = document.querySelector(`input[name="rooms[]"][value="<?= $preselect_room['room_id'] ?>"]`);
            if (checkbox) {
                checkbox.checked = true;
                checkbox.closest('.room-option').classList.add('selected');
            }
            calculateTotal();
        });
    <?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>