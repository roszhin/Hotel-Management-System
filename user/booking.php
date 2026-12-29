<?php
require_once '../db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['id'])) {
    header("Location: profile.php");
    exit();
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, h.name as hotel_name, h.location, h.images, h.price_per_night
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header("Location: profile.php");
    exit();
}

// Get payment details
$payment_stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ?");
$payment_stmt->execute([$booking_id]);
$payment = $payment_stmt->fetch();

// Calculate nights
$checkin = new DateTime($booking['check_in']);
$checkout = new DateTime($booking['check_out']);
$nights = $checkin->diff($checkout)->days;

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
    $stmt->execute([$booking_id]);
    
    // Create notification
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        'Booking Cancelled',
        "Your booking at {$booking['hotel_name']} has been cancelled.",
        'booking'
    ]);
    
    // Refund payment if exists
    if ($payment && $payment['status'] === 'completed') {
        $stmt = $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE booking_id = ?");
        $stmt->execute([$booking_id]);
        
        // Add refund notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, ?)
        ");
    $stmt->execute([
        $user_id,
        'Refund Processed',
        "Your payment for booking at {$booking['hotel_name']} has been refunded.",
        'payment'
    ]);
}

redirectWithMessage("booking.php?id=$booking_id", 'success', 'Booking cancelled successfully.');
}

// Handle payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $payment_method = sanitizeInput($_POST['payment_method']);
    $card_number = sanitizeInput($_POST['card_number']);
    $card_expiry = sanitizeInput($_POST['card_expiry']);
    $card_cvv = sanitizeInput($_POST['card_cvv']);
    
    // Validate payment details (simplified for project demonstration)
    $errors = [];
    
    // Remove spaces from card number for validation
    $clean_card_number = str_replace(' ', '', $card_number);
    
    if (empty($clean_card_number) || strlen($clean_card_number) !== 16 || !is_numeric($clean_card_number)) {
        $errors['card_number'] = 'Card number must be 16 digits';
    }
    
    if (empty($card_expiry) || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)) {
        $errors['card_expiry'] = 'Please use format MM/YY';
    }
    
    if (empty($card_cvv) || strlen($card_cvv) !== 3 || !is_numeric($card_cvv)) {
        $errors['card_cvv'] = 'CVV must be 3 digits';
    }
    
    if (empty($errors)) {
        // Process payment (simulated)
        $transaction_id = 'txn_' . uniqid();
        
        if ($payment) {
            // Update existing payment
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET payment_method = ?, transaction_id = ?, status = 'completed'
                WHERE booking_id = ?
            ");
            $stmt->execute([$payment_method, $transaction_id, $booking_id]);
        } else {
            // Create new payment
            $stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status)
                VALUES (?, ?, ?, ?, 'completed')
            ");
            $stmt->execute([$booking_id, $booking['total_price'], $payment_method, $transaction_id]);
        }
        
        // Update booking status
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
        $stmt->execute([$booking_id]);
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            'Payment Successful',
            "Your payment for booking at {$booking['hotel_name']} was successful.",
            'payment'
        ]);
        
        redirectWithMessage("booking.php?id=$booking_id", 'success', 'Payment processed successfully!');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking #<?= $booking_id ?> - LuxStay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Booking Details Section -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Booking #<?= $booking_id ?></h1>
                <div class="badge bg-<?= $booking['status'] == 'confirmed' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger') ?> fs-6">
                    <?= ucfirst($booking['status']) ?>
                </div>
            </div>
            
            <div class="row">
                <!-- Booking Info -->
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="h5 mb-0">Hotel Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="d-flex">
                                <?php $images = json_decode($booking['images'], true); ?>
                                <img src="../assets/images/<?= $images[0] ?>" alt="<?= $booking['hotel_name'] ?>" class="rounded me-4" style="width: 120px; height: 100px; object-fit: cover;">
                                <div>
                                    <h4><?= $booking['hotel_name'] ?></h4>
                                    <p class="text-muted mb-1"><i class="fas fa-map-marker-alt me-2"></i> <?= $booking['location'] ?></p>
                                    <p class="mb-0">₹<?= number_format($booking['price_per_night'], 2) ?> / night</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="h5 mb-0">Booking Details</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <span class="text-muted d-block">Check-in</span>
                                    <strong><?= date('M j, Y', strtotime($booking['check_in'])) ?></strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <span class="text-muted d-block">Check-out</span>
                                    <strong><?= date('M j, Y', strtotime($booking['check_out'])) ?></strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <span class="text-muted d-block">Nights</span>
                                    <strong><?= $nights ?></strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <span class="text-muted d-block">Guests</span>
                                    <strong><?= $booking['guests'] ?> guest<?= $booking['guests'] > 1 ? 's' : '' ?></strong>
                                </div>
                                <?php if (!empty($booking['special_requests'])): ?>
                                    <div class="col-12">
                                        <span class="text-muted d-block">Special Requests</span>
                                        <strong><?= $booking['special_requests'] ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">Price Breakdown</h3>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>₹<?= number_format($booking['price_per_night'], 2) ?> x <?= $nights ?> nights</span>
                                <span>₹<?= number_format($booking['price_per_night'] * $nights, 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Service fee</span>
                                <span>₹<?= number_format($booking['price_per_night'] * $nights * 0.1, 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 fw-bold">
                                <span>Total</span>
                                <span>₹<?= number_format($booking['total_price'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Payment & Actions -->
                <div class="col-lg-4">
                    <?php if ($booking['status'] === 'pending'): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h3 class="h5 mb-0">Complete Payment</h3>
                            </div>
                            <div class="card-body">
                                <?php if (isset($success_message)): ?>
                                    <div class="alert alert-success">
                                        <?= $success_message ?>
                                    </div>
                                <?php endif; ?>
                                <form action="" method="POST">
                                    <div class="mb-3">
                                        <label for="payment_method" class="form-label">Payment Method</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="credit_card">Credit Card</option>
                                            <option value="debit_card">Debit Card</option>
                                            <option value="paypal">PayPal</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="card_number" class="form-label">Card Number</label>
                                        <input type="text" class="form-control <?= isset($errors['card_number']) ? 'is-invalid' : '' ?>" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" required
                                               value="<?= isset($_POST['card_number']) ? htmlspecialchars($_POST['card_number']) : '' ?>">
                                        <?php if (isset($errors['card_number'])): ?>
                                            <div class="invalid-feedback"><?= $errors['card_number'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="card_expiry" class="form-label">Expiry Date</label>
                                            <input type="text" class="form-control <?= isset($errors['card_expiry']) ? 'is-invalid' : '' ?>" id="card_expiry" name="card_expiry" placeholder="MM/YY" required
                                                   value="<?= isset($_POST['card_expiry']) ? htmlspecialchars($_POST['card_expiry']) : '' ?>">
                                            <?php if (isset($errors['card_expiry'])): ?>
                                                <div class="invalid-feedback"><?= $errors['card_expiry'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="card_cvv" class="form-label">CVV</label>
                                            <input type="text" class="form-control <?= isset($errors['card_cvv']) ? 'is-invalid' : '' ?>" id="card_cvv" name="card_cvv" placeholder="123" required
                                                   value="<?= isset($_POST['card_cvv']) ? htmlspecialchars($_POST['card_cvv']) : '' ?>">
                                            <?php if (isset($errors['card_cvv'])): ?>
                                                <div class="invalid-feedback"><?= $errors['card_cvv'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="process_payment" class="btn btn-primary w-100">Pay Now</button>
                                    
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <p class="mb-1"><strong>Test Card:</strong> Use any 16-digit number</p>
                                        <p class="mb-1"><strong>Expiry:</strong> Any future date in MM/YY format</p>
                                        <p class="mb-0"><strong>CVV:</strong> Any 3-digit number</p>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php elseif ($booking['status'] === 'confirmed'): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h3 class="h5 mb-0">Payment Details</h3>
                            </div>
                            <div class="card-body">
                                <?php if ($payment): ?>
                                    <div class="mb-3">
                                        <span class="text-muted d-block">Amount Paid</span>
                                        <strong>₹<?= number_format($payment['amount'], 2) ?></strong>
                                    </div>
                                    <div class="mb-3">
                                        <span class="text-muted d-block">Payment Method</span>
                                        <strong><?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></strong>
                                    </div>
                                    <div class="mb-3">
                                        <span class="text-muted d-block">Transaction ID</span>
                                        <strong><?= $payment['transaction_id'] ?></strong>
                                    </div>
                                    <div class="mb-3">
                                        <span class="text-muted d-block">Status</span>
                                        <span class="badge bg-<?= $payment['status'] == 'completed' ? 'success' : 'secondary' ?>"><?= ucfirst($payment['status']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php
                                $today = new DateTime();
                                $checkin_date = new DateTime($booking['check_in']);
                                
                                if ($today < $checkin_date): ?>
                                    <form action="" method="POST" class="mt-3">
                                        <button type="submit" name="cancel_booking" class="btn btn-outline-danger w-100" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                            Cancel Booking
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">Need Help?</h3>
                        </div>
                        <div class="card-body">
                            <p>If you have any questions about your booking, our customer service team is happy to help.</p>
                            <div class="d-grid gap-2">
                                <a href="#" class="btn btn-outline-primary">
                                    <i class="fas fa-envelope me-2"></i> Contact Support
                                </a>
                                <a href="#" class="btn btn-outline-secondary">
                                    <i class="fas fa-phone me-2"></i> Call Us
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html>