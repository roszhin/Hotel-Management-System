<?php
require_once '../db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user bookings
$bookings_stmt = $pdo->prepare("
    SELECT b.*, h.name as hotel_name, h.location, h.images 
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$bookings_stmt->execute([$user_id]);
$bookings = $bookings_stmt->fetchAll();

// Get notifications
$notifications_stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$notifications_stmt->execute([$user_id]);
$notifications = $notifications_stmt->fetchAll();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name = sanitizeInput($_POST['last_name']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    
    $errors = [];
    
    if (empty($first_name)) {
        $errors['first_name'] = 'First name is required';
    }
    
    if (empty($last_name)) {
        $errors['last_name'] = 'Last name is required';
    }
    
    // Handle profile image upload
    $profile_image = $user['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_name = generateFileName($_FILES['profile_image']['name']);
            $upload_path = '../assets/images/' . $file_name;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                // Delete old profile image if it exists and is not the default
                if ($profile_image && $profile_image !== 'default-avatar.jpg') {
                    $old_image_path = '../assets/images/' . $profile_image;
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $profile_image = $file_name;
            } else {
                $errors['profile_image'] = 'Failed to upload image';
            }
        } else {
            $errors['profile_image'] = 'Only JPG, PNG, and GIF images are allowed';
        }
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, phone = ?, address = ?, profile_image = ?
            WHERE id = ?
        ");
        $stmt->execute([$first_name, $last_name, $phone, $address, $profile_image, $user_id]);
        
        // Update session variables
        $_SESSION['user_name'] = $first_name . ' ' . $last_name;
        $_SESSION['profile_image'] = $profile_image;
        
        redirectWithMessage("profile.php", 'success', 'Profile updated successfully!');
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if (empty($current_password)) {
        $errors['current_password'] = 'Current password is required';
    }
    
    if (empty($new_password)) {
        $errors['new_password'] = 'New password is required';
    } elseif (strlen($new_password) < 6) {
        $errors['new_password'] = 'Password must be at least 6 characters long';
    }
    
    if ($new_password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if (empty($errors)) {
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            redirectWithMessage("profile.php", 'success', 'Password changed successfully!');
        } else {
            $errors['current_password'] = 'Current password is incorrect';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - LuxStay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Profile Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <img src="../assets/images/<?= $user['profile_image'] ?: 'default-avatar.jpg' ?>" alt="Profile" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                            <h3><?= $user['first_name'] ?> <?= $user['last_name'] ?></h3>
                            <p class="text-muted">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                            
                            <div class="list-group">
                                <a href="#profile" class="list-group-item list-group-item-action active" data-bs-toggle="tab">
                                    <i class="fas fa-user me-2"></i> Profile Information
                                </a>
                                <a href="#bookings" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                                    <i class="fas fa-calendar-check me-2"></i> My Bookings
                                </a>
                                <a href="#notifications" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                                    <i class="fas fa-bell me-2"></i> Notifications
                                </a>
                                <a href="#security" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                                    <i class="fas fa-lock me-2"></i> Security
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Content -->
                <div class="col-lg-8">
                    <div class="tab-content">
                        <!-- Profile Information Tab -->
                        <div class="tab-pane fade show active" id="profile">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="h5 mb-0">Profile Information</h3>
                                </div>
                                <div class="card-body">
                                    <form action="" method="POST" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="first_name" class="form-label">First Name</label>
                                                <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" id="first_name" name="first_name" required
                                                       value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : $user['first_name'] ?>">
                                                <?php if (isset($errors['first_name'])): ?>
                                                    <div class="invalid-feedback"><?= $errors['first_name'] ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="last_name" class="form-label">Last Name</label>
                                                <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" id="last_name" name="last_name" required
                                                       value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : $user['last_name'] ?>">
                                                <?php if (isset($errors['last_name'])): ?>
                                                    <div class="invalid-feedback"><?= $errors['last_name'] ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" value="<?= $user['email'] ?>" disabled>
                                            <small class="form-text text-muted">Email cannot be changed</small>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="phone" class="form-label">Phone Number</label>
                                                <input type="tel" class="form-control" id="phone" name="phone"
                                                       value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : $user['phone'] ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="profile_image" class="form-label">Profile Image</label>
                                                <input type="file" class="form-control <?= isset($errors['profile_image']) ? 'is-invalid' : '' ?>" id="profile_image" name="profile_image" accept="image/*">
                                                <?php if (isset($errors['profile_image'])): ?>
                                                    <div class="invalid-feedback"><?= $errors['profile_image'] ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="address" class="form-label">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="3"><?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : $user['address'] ?></textarea>
                                        </div>
                                        
                                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Bookings Tab -->
                        <div class="tab-pane fade" id="bookings">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="h5 mb-0">My Bookings</h3>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($bookings)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Hotel</th>
                                                        <th>Dates</th>
                                                        <th>Guests</th>
                                                        <th>Total</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($bookings as $booking): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <?php $images = json_decode($booking['images'], true); ?>
                                                                    <img src="../assets/images/<?= $images[0] ?>" alt="<?= $booking['hotel_name'] ?>" class="rounded me-2" width="40" height="40" style="object-fit: cover;">
                                                                    <div>
                                                                        <div class="fw-bold"><?= $booking['hotel_name'] ?></div>
                                                                        <small class="text-muted"><?= $booking['location'] ?></small>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <?= date('M j', strtotime($booking['check_in'])) ?> - <?= date('M j, Y', strtotime($booking['check_out'])) ?>
                                                            </td>
                                                            <td><?= $booking['guests'] ?></td>
                                                            <td>₹<?= number_format($booking['total_price'], 2) ?></td>
                                                            <td>
                                                                <span class="badge bg-<?= $booking['status'] == 'confirmed' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                                                    <?= ucfirst($booking['status']) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <a href="booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">You haven't made any bookings yet.</p>
                                        <a href="search.php" class="btn btn-primary">Find Hotels</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notifications Tab -->
                        <div class="tab-pane fade" id="notifications">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h3 class="h5 mb-0">Notifications</h3>
                                    <a href="#" class="btn btn-sm btn-outline-secondary">Mark all as read</a>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (!empty($notifications)): ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($notifications as $notification): ?>
                                                <div class="list-group-item <?= $notification['is_read'] ? '' : 'bg-light' ?>">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?= $notification['title'] ?></h6>
                                                            <p class="mb-1"><?= $notification['message'] ?></p>
                                                            <small class="text-muted"><?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?></small>
                                                        </div>
                                                        <span class="badge bg-<?= $notification['type'] == 'booking' ? 'primary' : ($notification['type'] == 'payment' ? 'success' : 'info') ?>">
                                                            <?= ucfirst($notification['type']) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-bell fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No notifications yet</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Security Tab -->
                        <div class="tab-pane fade" id="security">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="h5 mb-0">Change Password</h3>
                                </div>
                                <div class="card-body">
                                    <form action="" method="POST">
                                        <div class="mb-3">
                                            <label for="current_password" class="form-label">Current Password</label>
                                            <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" id="current_password" name="current_password" required>
                                            <?php if (isset($errors['current_password'])): ?>
                                                <div class="invalid-feedback"><?= $errors['current_password'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="new_password" class="form-label">New Password</label>
                                            <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" id="new_password" name="new_password" required>
                                            <?php if (isset($errors['new_password'])): ?>
                                                <div class="invalid-feedback"><?= $errors['new_password'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                                            <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" required>
                                            <?php if (isset($errors['confirm_password'])): ?>
                                                <div class="invalid-feedback"><?= $errors['confirm_password'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                                    </form>
                                </div>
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
        // Activate tab based on URL hash
        document.addEventListener('DOMContentLoaded', function() {
            const urlHash = window.location.hash;
            if (urlHash) {
                const tab = document.querySelector(`a[href="${urlHash}"]`);
                if (tab) {
                    new bootstrap.Tab(tab).show();
                }
            }
        });
    </script>
</body>
</html>