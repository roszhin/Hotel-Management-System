<?php
require_once '../db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if hotel ID is provided
if (!isset($_POST['hotel_id'])) {
    header("Location: search.php");
    exit();
}

$hotel_id = intval($_POST['hotel_id']);
$user_id = $_SESSION['user_id'];

// Check if user has a completed booking at this hotel
$booking_stmt = $pdo->prepare("
    SELECT id FROM bookings 
    WHERE hotel_id = ? AND user_id = ? AND status = 'completed'
    LIMIT 1
");
$booking_stmt->execute([$hotel_id, $user_id]);
$has_booking = $booking_stmt->fetch();

if (!$has_booking) {
    redirectWithMessage("hotel.php?id=$hotel_id", 'error', 'You must have a completed stay to review this hotel.');
}

// Check if user already reviewed this hotel
$review_stmt = $pdo->prepare("
    SELECT id FROM reviews 
    WHERE hotel_id = ? AND user_id = ?
");
$review_stmt->execute([$hotel_id, $user_id]);
$existing_review = $review_stmt->fetch();

if ($existing_review) {
    redirectWithMessage("hotel.php?id=$hotel_id", 'error', 'You have already reviewed this hotel.');
}

// Handle review submission
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $comment = sanitizeInput($_POST['comment']);
    
    // Validate inputs
    if ($rating < 1 || $rating > 5) {
        $errors['rating'] = 'Please select a valid rating';
    }
    
    if (empty($comment)) {
        $errors['comment'] = 'Please write a review';
    } elseif (strlen($comment) < 10) {
        $errors['comment'] = 'Review must be at least 10 characters long';
    }
    
    if (empty($errors)) {
        // Get booking ID
        $booking_id = $has_booking['id'];
        
        // Create review
        $stmt = $pdo->prepare("
            INSERT INTO reviews (user_id, hotel_id, booking_id, rating, comment)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $hotel_id, $booking_id, $rating, $comment]);
        
        // Update hotel rating
        $avg_rating_stmt = $pdo->prepare("
            SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
            FROM reviews 
            WHERE hotel_id = ?
        ");
        $avg_rating_stmt->execute([$hotel_id]);
        $rating_data = $avg_rating_stmt->fetch();
        
        $stmt = $pdo->prepare("UPDATE hotels SET rating = ? WHERE id = ?");
        $stmt->execute([$rating_data['avg_rating'], $hotel_id]);
        
        redirectWithMessage("hotel.php?id=$hotel_id", 'success', 'Thank you for your review!');
    }
}

// If there are errors, redirect back to hotel page
if (!empty($errors)) {
    $_SESSION['review_errors'] = $errors;
    $_SESSION['review_data'] = ['rating' => $rating, 'comment' => $comment];
    header("Location: hotel.php?id=$hotel_id");
    exit();
}
?>