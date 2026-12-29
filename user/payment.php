<?php
require_once '../db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['booking_id'])) {
    header("Location: profile.php");
    exit();
}

$booking_id = intval($_GET['booking_id']);
$user_id = $_SESSION['user_id'];

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, h.name as hotel_name, h.location
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking || $booking['status'] !== 'pending') {
    header("Location: profile.php");
    exit();
}

// Calculate nights
$checkin = new DateTime($booking['check_in']);
$checkout = new DateTime($booking['check_out']);
$nights = $checkin->diff($checkout)->days;

// Handle payment submission
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = sanitizeInput($_POST['payment_method']);
    $card_name = sanitizeInput($_POST['card_name']);
    $card_number = sanitizeInput($_POST['card_number']);
    $card_expiry = sanitizeInput($_POST['card_expiry']);
    $card_cvv = sanitizeInput($_POST['card_cvv']);
    
    // Validate inputs
    if (empty($card_name)) {
        $errors['card_name'] = 'Card holder name is required';
    }
    
    if (empty($card_number) || strlen(str_replace(' ', '', $card_number)) !== 16) {
        $errors['card_number'] = 'Invalid card number';
    }
    
    if (empty($card_expiry) || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)) {
        $errors['card_expiry'] = 'Invalid expiry date';
    }
    
    if (empty($card_cvv) || strlen($card_cvv) !== 3) {
        $errors['card_cvv'] = 'Invalid CVV';
    }
    
    if (empty($errors)) {
        // Process payment (simulated)
        $transaction_id = 'txn_' . uniqid();
        
        // Create payment record
        $stmt = $pdo->prepare("
            INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status)
            VALUES (?, ?, ?, ?, 'completed')
        ");
        $stmt->execute([$booking_id, $booking['total_price'], $payment_method, $transaction_id]);
        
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
        
        $success = 'Payment processed successfully!';
        
        // Refresh booking data
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - LuxStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Payment Section -->
    <section class="payment-section">
        <div class="container">
            <div class="payment-content">
                <!-- Booking Summary -->
                <div class="payment-summary">
                    <h2>Booking Summary</h2>
                    <div class="summary-card">
                        <h3><?= $booking['hotel_name'] ?></h3>
                        <p class="location"><?= $booking['location'] ?></p>
                        
                        <div class="booking-dates">
                            <div class="date-item">
                                <span>Check-in</span>
                                <strong><?= date('M j, Y', strtotime($booking['check_in'])) ?></strong>
                            </div>
                            <div class="date-item">
                                <span>Check-out</span>
                                <strong><?= date('M j, Y', strtotime($booking['check_out'])) ?></strong>
                            </div>
                            <div class="date-item">
                                <span>Nights</span>
                                <strong><?= $nights ?></strong>
                            </div>
                            <div class="date-item">
                                <span>Guests</span>
                                <strong><?= $booking['guests'] ?></strong>
                            </div>
                        </div>
                        
                        <div class="price-breakdown">
                            <h4>Price Details</h4>
                            <div class="price-item">
                                <span>Room price</span>
                                <span>$<?= number_format($booking['total_price'] / 1.1, 2) ?></span>
                            </div>
                            <div class="price-item">
                                <span>Service fee</span>
                                <span>$<?= number_format($booking['total_price'] * 0.1, 2) ?></span>
                            </div>
                            <div class="price-total">
                                <span>Total</span>
                                <span>$<?= number_format($booking['total_price'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Form -->
                <div class="payment-form-container">
                    <h2>Payment Details</h2>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?= $success ?>
                            <p>Redirecting to your booking...</p>
                        </div>
                        <script>
                            setTimeout(function() {
                                window.location.href = 'booking.php?id=<?= $booking_id ?>';
                            }, 3000);
                        </script>
                    <?php else: ?>
                        <form action="" method="POST" class="payment-form">
                            <div class="form-group">
                                <label for="payment_method">Payment Method</label>
                                <select id="payment_method" name="payment_method" required>
                                    <option value="credit_card">Credit Card</option>
                                    <option value="debit_card">Debit Card</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="card_name">Card Holder Name</label>
                                <input type="text" id="card_name" name="card_name" required>
                                <?php if (isset($errors['card_name'])): ?>
                                    <span class="error"><?= $errors['card_name'] ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="card_number">Card Number</label>
                                <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" required>
                                <?php if (isset($errors['card_number'])): ?>
                                    <span class="error"><?= $errors['card_number'] ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card_expiry">Expiry Date</label>
                                    <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" required>
                                    <?php if (isset($errors['card_expiry'])): ?>
                                        <span class="error"><?= $errors['card_expiry'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="card_cvv">CVV</label>
                                    <input type="text" id="card_cvv" name="card_cvv" placeholder="123" required>
                                    <?php if (isset($errors['card_cvv'])): ?>
                                        <span class="error"><?= $errors['card_cvv'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-primary btn-pay">
                                <i class="fas fa-lock"></i>
                                Pay $<?= number_format($booking['total_price'], 2) ?>
                            </button>
                            
                            <p class="security-note">
                                <i class="fas fa-shield-alt"></i>
                                Your payment is secured with SSL encryption
                            </p>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script src="../assets/js/script.js"></script>
    <script>
        // Format card number
        document.getElementById('card_number').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').replace(/(.{4})/g, '$1 ').trim();
        });
        
        // Format expiry date
        document.getElementById('card_expiry').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').replace(/(\d{2})(\d)/, '$1/$2').substring(0, 5);
        });
        
        // Restrict CVV to 3 digits
        document.getElementById('card_cvv').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 3);
        });
    </script>
</body>
</html>