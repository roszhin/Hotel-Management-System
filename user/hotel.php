<?php
require_once '../db.php';

// Check if hotel ID is provided
if (!isset($_GET['id'])) {
    header("Location: search.php");
    exit();
}

$hotel_id = intval($_GET['id']);

// Get hotel details
$stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt->execute([$hotel_id]);
$hotel = $stmt->fetch();

if (!$hotel) {
    header("Location: search.php");
    exit();
}

// Get reviews
$reviews_stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name, u.profile_image 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.hotel_id = ? 
    ORDER BY r.created_at DESC
");
$reviews_stmt->execute([$hotel_id]);
$reviews = $reviews_stmt->fetchAll();

// Calculate average rating
$avg_rating_stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating FROM reviews WHERE hotel_id = ?");
$avg_rating_stmt->execute([$hotel_id]);
$avg_rating = $avg_rating_stmt->fetch();
$avg_rating = round($avg_rating['avg_rating'], 1);

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    // Redirect to login if not logged in
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = "hotel.php?id=$hotel_id";
        header("Location: login.php");
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $check_in = sanitizeInput($_POST['check_in']);
    $check_out = sanitizeInput($_POST['check_out']);
    $guests = intval($_POST['guests']);
    $special_requests = sanitizeInput($_POST['special_requests']);
    
    // Validate dates
    $errors = [];
    
    $today = new DateTime();
    $checkin_date = new DateTime($check_in);
    $checkout_date = new DateTime($check_out);
    
    if ($checkin_date < $today) {
        $errors['check_in'] = 'Check-in date cannot be in the past';
    }
    
    if ($checkout_date <= $checkin_date) {
        $errors['check_out'] = 'Check-out date must be after check-in date';
    }
    
    if ($guests < 1) {
        $errors['guests'] = 'Number of guests must be at least 1';
    }
    
    if (empty($errors)) {
        // Calculate total price
        $nights = $checkin_date->diff($checkout_date)->days;
        $total_price = $hotel['price_per_night'] * $nights * 1.1; // Including 10% service fee
        
        // Create booking
        $stmt = $pdo->prepare("
            INSERT INTO bookings (user_id, hotel_id, check_in, check_out, guests, total_price, special_requests)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $hotel_id, $check_in, $check_out, $guests, $total_price, $special_requests]);
        
        $booking_id = $pdo->lastInsertId();
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            'Booking Created',
            "Your booking at {$hotel['name']} has been created. Please complete payment to confirm.",
            'booking'
        ]);
        
        redirectWithMessage("booking.php?id=$booking_id", 'success', 'Booking created successfully! Please complete payment to confirm your reservation.');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $hotel['name'] ?> - LuxStay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Hotel Details Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Hotel Images -->
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-body p-0">
                            <?php 
                            $images = json_decode($hotel['images'], true);
                            if (!empty($images)): 
                            ?>
                                <div id="hotelCarousel" class="carousel slide" data-bs-ride="carousel">
                                    <div class="carousel-indicators">
                                        <?php for ($i = 0; $i < count($images); $i++): ?>
                                            <button type="button" data-bs-target="#hotelCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-current="true" aria-label="Slide <?= $i + 1 ?>"></button>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="carousel-inner">
                                        <?php foreach ($images as $index => $image): ?>
                                            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                                <img src="../assets/images/<?= $image ?>" class="d-block w-100" alt="<?= $hotel['name'] ?>" style="height: 400px; object-fit: cover;">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#hotelCarousel" data-bs-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                        <span class="visually-hidden">Previous</span>
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#hotelCarousel" data-bs-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                        <span class="visually-hidden">Next</span>
                                    </button>
                                </div>
                            <?php else: ?>
                                <img src="../assets/images/placeholder.jpg" class="card-img-top" alt="<?= $hotel['name'] ?>" style="height: 400px; object-fit: cover;">
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Hotel Info -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h1 class="h3"><?= $hotel['name'] ?></h1>
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= round($avg_rating) ? 'text-warning' : 'text-secondary' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="fw-bold"><?= $avg_rating ?: 'No ratings yet' ?></span>
                                </div>
                            </div>
                            
                            <p class="text-muted mb-3"><i class="fas fa-map-marker-alt me-2"></i> <?= $hotel['location'] ?></p>
                            
                            <div class="mb-4">
                                <h3 class="h5">Description</h3>
                                <p><?= $hotel['description'] ?></p>
                            </div>
                            
                            <div class="mb-4">
                                <h3 class="h5">Amenities</h3>
                                <div class="row">
                                    <?php 
                                    $amenities = json_decode($hotel['amenities'], true);
                                    if (!empty($amenities)): 
                                        foreach ($amenities as $amenity):
                                    ?>
                                        <div class="col-md-6 mb-2">
                                            <i class="fas fa-check text-success me-2"></i> <?= $amenity ?>
                                        </div>
                                    <?php 
                                        endforeach;
                                    endif; 
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">Guest Reviews</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($reviews)): ?>
                                <?php foreach ($reviews as $review): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <img src="../assets/images/<?= $review['profile_image'] ?: 'default-avatar.jpg' ?>" alt="<?= $review['first_name'] ?>" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover;">
                                            <div>
                                                <strong><?= $review['first_name'] ?> <?= $review['last_name'] ?></strong>
                                                <div>
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-warning' : 'text-secondary' ?>" style="font-size: 0.8rem;"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <small class="text-muted ms-auto"><?= date('M j, Y', strtotime($review['created_at'])) ?></small>
                                        </div>
                                        <?php if (!empty($review['comment'])): ?>
                                            <p class="mb-0"><?= $review['comment'] ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No reviews yet for this hotel.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Booking Form -->
                <div class="col-lg-4">
                    <div class="card sticky-top" style="top: 20px;">
                        <div class="card-header bg-primary text-white">
                            <h3 class="h5 mb-0">Book Now</h3>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="h4 mb-0">₹<?= number_format($hotel['price_per_night'], 2) ?></span>
                                <small class="text-muted">per night</small>
                            </div>
                            
                            <form action="" method="POST">
                                <div class="mb-3">
                                    <label for="check_in" class="form-label">Check-in</label>
                                    <input type="date" class="form-control <?= isset($errors['check_in']) ? 'is-invalid' : '' ?>" id="check_in" name="check_in" required
                                           value="<?= isset($_POST['check_in']) ? htmlspecialchars($_POST['check_in']) : '' ?>">
                                    <?php if (isset($errors['check_in'])): ?>
                                        <div class="invalid-feedback"><?= $errors['check_in'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="check_out" class="form-label">Check-out</label>
                                    <input type="date" class="form-control <?= isset($errors['check_out']) ? 'is-invalid' : '' ?>" id="check_out" name="check_out" required
                                           value="<?= isset($_POST['check_out']) ? htmlspecialchars($_POST['check_out']) : '' ?>">
                                    <?php if (isset($errors['check_out'])): ?>
                                        <div class="invalid-feedback"><?= $errors['check_out'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="guests" class="form-label">Guests</label>
                                    <select class="form-select <?= isset($errors['guests']) ? 'is-invalid' : '' ?>" id="guests" name="guests" required>
                                        <option value="1" <?= isset($_POST['guests']) && $_POST['guests'] == 1 ? 'selected' : '' ?>>1 Guest</option>
                                        <option value="2" <?= (isset($_POST['guests']) && $_POST['guests'] == 2) || !isset($_POST['guests']) ? 'selected' : '' ?>>2 Guests</option>
                                        <option value="3" <?= isset($_POST['guests']) && $_POST['guests'] == 3 ? 'selected' : '' ?>>3 Guests</option>
                                        <option value="4" <?= isset($_POST['guests']) && $_POST['guests'] == 4 ? 'selected' : '' ?>>4 Guests</option>
                                    </select>
                                    <?php if (isset($errors['guests'])): ?>
                                        <div class="invalid-feedback"><?= $errors['guests'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="special_requests" class="form-label">Special Requests (Optional)</label>
                                    <textarea class="form-control" id="special_requests" name="special_requests" rows="3"><?= isset($_POST['special_requests']) ? htmlspecialchars($_POST['special_requests']) : '' ?></textarea>
                                </div>
                                
                                <button type="submit" name="book_now" class="btn btn-primary w-100 py-2">Book Now</button>
                            </form>
                            
                            <div class="mt-3 p-3 bg-light rounded">
                                <p class="mb-1"><i class="fas fa-info-circle me-2"></i> Free cancellation up to 24 hours before check-in</p>
                                <p class="mb-0"><i class="fas fa-shield-alt me-2"></i> Secure payment with encryption</p>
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
    <script>
        // Set minimum dates for check-in and check-out
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);
            
            const formatDate = (date) => {
                return date.toISOString().split('T')[0];
            };
            
            const checkInInput = document.getElementById('check_in');
            const checkOutInput = document.getElementById('check_out');
            
            checkInInput.min = formatDate(today);
            checkOutInput.min = formatDate(tomorrow);
            
            // Set check-out min date based on check-in date
            checkInInput.addEventListener('change', function() {
                const checkInDate = new Date(this.value);
                const minCheckOut = new Date(checkInDate);
                minCheckOut.setDate(minCheckOut.getDate() + 1);
                checkOutInput.min = formatDate(minCheckOut);
                
                // If current check-out is before new min, reset it
                if (new Date(checkOutInput.value) < minCheckOut) {
                    checkOutInput.value = formatDate(minCheckOut);
                }
            });
        });
    </script>
</body>
</html>