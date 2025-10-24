<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch notifications from the database
$notif_sql = "SELECT message, status FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($notif_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notif_result = $stmt->get_result();
$notifications = $notif_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch the latest booking status
$sql = "SELECT status FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$latest_booking = $result->fetch_assoc();
$stmt->close();

$booking_status = $latest_booking['status'] ?? null;

// Check for new notifications
$has_new_notification = false;
foreach ($notifications as $notification) {
    if ($notification['status'] == 'unread') {
        $has_new_notification = true;
        break;
    }
}

// Update the notification count calculation to be more precise
$unread_count = 0;
foreach ($notifications as $notification) {
    if ($notification['status'] == 'unread') {
        $unread_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Badminton Court Booking</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { height: 100%; width: 100%; }
    body {
        font-family: Arial, sans-serif;
        background: url('1.png') no-repeat center center fixed;
        background-size: cover;
        color: white;
    }
    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #007D14;
        padding: 10px 20px;
        position: relative;
        z-index: 1100;
    }
    .logo { font-size: 24px; font-weight: bold; }
    nav ul { list-style: none; display: flex; margin: 0; padding: 0; align-items: center; }
    nav ul li { margin: 0 15px; }
    nav ul li a {
        text-decoration: none;
        color: white;
        font-weight: bold;
        font-size: 16px;
    }

    .header-right {
        display: flex;
        align-items: center;
        position: relative;
    }

    /* Enhanced Notification Button Styles */
    .notification-btn {
        background: #007D14;
        border: none;
        color: white;
        border-radius: 50%;
        cursor: pointer;
        box-shadow: none;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.3s ease;
        width: 40px;
        height: 40px;
        font-size: 18px;
        margin-left: 15px;
        position: relative;
    }
    .notification-btn:hover {
        background: #005a0a;
    }
    .notification-btn .bell-icon {
        position: relative;
    }
    .notification-btn .red-dot {
        position: absolute;
        top: 4px;
        right: 4px;
        width: 8px;
        height: 8px;
        background: red;
        border-radius: 50%;
        display: <?= $has_new_notification ? 'inline-block' : 'none' ?>;
    }
    
    /* Update Notification Count Badge Style */
    .notification-count {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ff0000;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 12px;
        min-width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    @keyframes bellShake {
        0% { transform: rotate(0); }
        15% { transform: rotate(5deg); }
        30% { transform: rotate(-5deg); }
        45% { transform: rotate(4deg); }
        60% { transform: rotate(-4deg); }
        75% { transform: rotate(2deg); }
        85% { transform: rotate(-2deg); }
        92% { transform: rotate(1deg); }
        100% { transform: rotate(0); }
    }

    .bell-shake {
        animation: bellShake 1s cubic-bezier(.36,.07,.19,.97) infinite;
        transform-origin: top center;
    }

    /* Notification panel */
    .notification-panel {
        position: absolute;
        top: 50px;
        right: 0;
        width: 300px;
        background: white;
        color: black;
        border-radius: 10px;
        box-shadow: none;
        padding: 10px;
        z-index: 1200;
        transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
        display: none;
        opacity: 0;
        transform: translateY(20px);
    }
    .notification-panel p { margin: 10px 0; font-size: 14px; }
    .notification-panel .close-btn {
        text-align: right;
        font-size: 12px;
        cursor: pointer;
        padding: 5px;
    }

    /* User profile box */
    .user-profile {
        display: flex;
        align-items: center;
        background-color: #fff;
        border-radius: 8px;
        padding: 5px 10px;
        cursor: pointer;
        margin-left: 15px;
        position: relative;
        color: white;
    }
    .user-icon {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #333;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        margin-right: 8px;
    }
    .user-name {
        font-size: 14px;
        font-weight: bold;
        color: black;
    }

    .user-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 50px;
        background: white;
        color: black;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        overflow: hidden;
        z-index: 1300;
        min-width: 150px;
    }
    .user-dropdown a {
        display: block;
        padding: 10px 15px;
        text-decoration: none;
        color: black;
        font-size: 14px;
    }
    .user-dropdown a:hover {
        background: #f0f0f0;
    }

    .hero {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 80vh;
        text-align: center;
        padding: 0 20px;
    }
    h1 {
        font-size: 60px;
        margin-bottom: 20px;
        text-shadow: 1px 1px 4px rgba(0,0,0,0.7);
    }
    p {
        font-size: 22px;
        text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
    }

    .history-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #007D14;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.3s ease;
        color: white;
        font-size: 24px;
        z-index: 1050;
        border: none;
    }
    .history-btn:hover {
        background: #005a0a;
    }

    /* Notification Message Style */
    .notification-item {
        padding: 10px;
        border-bottom: 1px solid #eee;
        position: relative;
    }

    .notification-item.unread {
        background: #f0f7ff;
    }
</style>
</head>
<body>

<header>
    <div class="logo">BADMINTON</div>
    <div class="header-right">

        <nav>
            <ul>
                <li><a href="#">Home</a></li>
                <li><a href="booking.php">Booking</a></li>
                <li><a href="events.php">Events</a></li>
            </ul>
        </nav>

        <!-- Update the notification button -->
        <button class="notification-btn" onclick="toggleNotification()" title="Notifications">
            <i class="fas fa-bell bell-icon <?= $has_new_notification ? 'bell-shake' : '' ?>"></i>
            <?php if ($unread_count > 0): ?>
                <span class="notification-count"><?= $unread_count ?></span>
            <?php endif; ?>
        </button>

        <!-- User Profile with Icon -->
        <div class="user-profile" onclick="toggleUserDropdown()">
            <div class="user-icon"><i class="fas fa-user"></i></div>
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <div class="user-dropdown" id="userDropdownMenu">
                <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                <a href="index.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<section class="hero">
    <h1>BADMINTON COURT RESERVATION</h1>
    <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
</section>

<a href="history.php" class="history-btn" title="History">
    <i class="fas fa-history"></i>
</a>

<!-- Update the notification panel content -->
<div class="notification-panel" id="notificationPanel">
    <div class="close-btn" onclick="toggleNotification()">✖ Close</div>
    <p><strong>Notifications (<?= $unread_count ?> unread)</strong></p>
    <?php if (!empty($notifications)): ?>
        <?php foreach ($notifications as $notification): ?>
            <div class="notification-item <?= $notification['status'] === 'unread' ? 'unread' : '' ?>">
                <?= htmlspecialchars($notification['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No notifications.</p>
    <?php endif; ?>
</div>

<script>
function toggleNotification() {
    var panel = document.getElementById("notificationPanel");
    if (panel.style.display === "none" || panel.style.display === "") {
        panel.style.display = "block";
        setTimeout(() => {
            panel.style.opacity = "1";
            panel.style.transform = "translateY(0)";
        }, 10);
        markNotificationsRead();
    } else {
        panel.style.opacity = "0";
        panel.style.transform = "translateY(20px)";
        setTimeout(() => {
            panel.style.display = "none";
        }, 300);
    }
}

function markNotificationsRead() {
    fetch("mark_notifications_read.php", { method: "POST" })
        .then(response => response.text())
        .then(() => {
            document.getElementById("notificationDot").style.display = "none";
            // Remove bell shake and notification count
            document.querySelector('.bell-icon').classList.remove('bell-shake');
            const countBadge = document.querySelector('.notification-count');
            if (countBadge) countBadge.remove();
        });
}

document.addEventListener("click", function(event) {
    var panel = document.getElementById("notificationPanel");
    var button = document.querySelector(".notification-btn");
    if (!panel.contains(event.target) && !button.contains(event.target)) {
        panel.style.opacity = "0";
        panel.style.transform = "translateY(20px)";
        setTimeout(() => {
            panel.style.display = "none";
        }, 300);
    }

    var dropdown = document.getElementById("userDropdownMenu");
    var profile = document.querySelector(".user-profile");
    if (!profile.contains(event.target)) {
        dropdown.style.display = "none";
    }
});

function toggleUserDropdown() {
    var menu = document.getElementById("userDropdownMenu");
    menu.style.display = (menu.style.display === "block") ? "none" : "block";
}
</script>

</body>
</html>
