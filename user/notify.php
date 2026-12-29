<?php
require_once '../db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Mark all notifications as read
$update_stmt = $pdo->prepare("
    UPDATE notifications 
    SET is_read = 1 
    WHERE user_id = ? AND is_read = 0
");
$update_stmt->execute([$user_id]);

// Handle notification actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = sanitizeInput($_GET['action']);
    $notification_id = intval($_GET['id']);
    
    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        redirectWithMessage('notify.php', 'success', 'Notification deleted.');
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_all'])) {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->execute([$user_id]);
        redirectWithMessage('notify.php', 'success', 'All notifications deleted.');
    }
    
    if (isset($_POST['mark_all_read'])) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        redirectWithMessage('notify.php', 'success', 'All notifications marked as read.');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - LuxStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Notifications Section -->
    <section class="notifications-section">
        <div class="container">
            <div class="notifications-header">
                <h1>Notifications</h1>
                <div class="notifications-actions">
                    <form action="" method="POST" style="display: inline;">
                        <button type="submit" name="mark_all_read" class="btn-secondary">
                            <i class="fas fa-check-double"></i> Mark all as read
                        </button>
                    </form>
                    <form action="" method="POST" style="display: inline;">
                        <button type="submit" name="delete_all" class="btn-danger" 
                            onclick="return confirm('Are you sure you want to delete all notifications?')">
                            <i class="fas fa-trash"></i> Delete all
                        </button>
                    </form>
                </div>
            </div>
            
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>No notifications</h3>
                    <p>You don't have any notifications at this time.</p>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-card <?= $notification['is_read'] ? 'read' : 'unread' ?>">
                            <div class="notification-icon">
                                <?php switch ($notification['type']):
                                    case 'booking': ?>
                                        <i class="fas fa-calendar-check"></i>
                                        <?php break;
                                    case 'payment': ?>
                                        <i class="fas fa-credit-card"></i>
                                        <?php break;
                                    case 'promotion': ?>
                                        <i class="fas fa-percent"></i>
                                        <?php break;
                                    default: ?>
                                        <i class="fas fa-info-circle"></i>
                                <?php endswitch; ?>
                            </div>
                            
                            <div class="notification-content">
                                <h4><?= $notification['title'] ?></h4>
                                <p><?= $notification['message'] ?></p>
                                <span class="notification-time">
                                    <?= date('M j, Y \a\t g:i A', strtotime($notification['created_at'])) ?>
                                </span>
                            </div>
                            
                            <div class="notification-actions">
                                <a href="notify.php?action=delete&id=<?= $notification['id'] ?>" 
                                   class="delete-btn" 
                                   onclick="return confirm('Are you sure you want to delete this notification?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script src="../assets/js/script.js"></script>
</body>
</html>