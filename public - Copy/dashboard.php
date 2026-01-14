<?php
    session_start();
    require_once __DIR__ . '/../app/bootstrap.php';
    require_once __DIR__ . '/../app/config/config.php';

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Check if notifications table has is_read column
    $hasIsRead = false;
    $colRes = $conn->query("SHOW COLUMNS FROM `notifications` LIKE 'is_read'");
    if ($colRes && $colRes->num_rows > 0) {
        $hasIsRead = true;
    }

    // Get notifications (include id and is_read when available)
    if ($hasIsRead) {
        $notif_sql = "SELECT id, message, status, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    } else {
        $notif_sql = "SELECT id, message, status, NULL AS is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    }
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

    // Debug: Check total notifications
    $total_notifications = count($notifications);
    
    // Check for new notifications
    $has_new_notification = false;
    $unread_count = 0;
    $read_count = 0;
    
    foreach ($notifications as $notification) {
        $statusVal = isset($notification['status']) ? strtolower($notification['status']) : '';
        $isUnread = $hasIsRead ? (intval($notification['is_read']) === 0) : ($statusVal === 'unread');
        if ($isUnread) {
            $has_new_notification = true;
            $unread_count++;
        } else {
            $read_count++;
        }
    }

    // Function to extract court information from message
    function extractCourtFromMessage($message) {
        // Convert to lowercase for easier matching
        $message_lower = strtolower($message);
        
        // Pattern 1: Look for "court X" or "court no X"
        if (preg_match('/court\s*(?:no\.?\s*)?(\d+)/i', $message, $matches)) {
            return $matches[1];
        }
        
        // Pattern 2: Look for standalone numbers 1-4 in booking context
        if (preg_match('/\b([1-4])\b/', $message, $matches)) {
            // Check if this is likely a court number by context
            $booking_keywords = ['booking', 'reserved', 'booked', 'confirmed', 'pending', 'schedule', 'court'];
            foreach ($booking_keywords as $keyword) {
                if (strpos($message_lower, $keyword) !== false) {
                    return $matches[1];
                }
            }
        }
        
        // Pattern 3: Look for court number at the beginning of message
        if (preg_match('/^(\d)[\:\.\-]/', $message, $matches)) {
            return $matches[1];
        }
        
        // Pattern 4: Check for common court indicators
        $court_indicators = [
            'court 1' => '1',
            'court 2' => '2',
            'court 3' => '3',
            'court 4' => '4',
            'court1' => '1',
            'court2' => '2',
            'court3' => '3',
            'court4' => '4'
        ];
        
        foreach ($court_indicators as $indicator => $court_num) {
            if (strpos($message_lower, $indicator) !== false) {
                return $court_num;
            }
        }
        
        return null;
    }

    // Function to extract date from message
    function extractDateFromMessage($message) {
        // Try YYYY-MM-DD format
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $message, $matches)) {
            return $matches[1];
        }
        
        // Try MM/DD/YYYY format
        if (preg_match('/(\d{1,2}\/\d{1,2}\/\d{4})/', $message, $matches)) {
            return date('Y-m-d', strtotime($matches[1]));
        }
        
        // Try month name format
        if (preg_match('/(january|february|march|april|may|june|july|august|september|october|november|december)\s+\d{1,2},?\s+\d{4}/i', $message, $matches)) {
            return date('Y-m-d', strtotime($matches[1]));
        }
        
        return null;
    }

    // Function to extract time from message
    function extractTimeFromMessage($message) {
        // Try 12-hour format with AM/PM
        if (preg_match('/(\d{1,2}:\d{2}\s*(?:AM|PM|am|pm))/i', $message, $matches)) {
            return date('g:i A', strtotime($matches[1]));
        }
        
        // Try 24-hour format
        if (preg_match('/(\d{1,2}:\d{2})/', $message, $matches)) {
            $time = $matches[1];
            // If it's likely 24-hour format
            if (preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
                return date('g:i A', strtotime($time));
            }
            return $time;
        }
        
        return null;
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('assets/images/1.png') no-repeat center center fixed;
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .logo { font-size: 24px; font-weight: bold; }
        nav ul { list-style: none; display: flex; margin: 0; padding: 0; align-items: center; }
        nav ul li { margin: 0 15px; }
        nav ul li a {
            text-decoration: none;
            color: white;
            font-weight: bold;
            font-size: 16px;
            transition: color 0.3s ease;
        }
        nav ul li a:hover {
            color: #e0e0e0;
        }

        .header-right {
            display: flex;
            align-items: center;
            position: relative;
        }

        .user-profile {
            display: flex;
            align-items: center;
            background-color: white;
            border-radius: 20px;
            padding: 6px 12px;
            margin-left: 15px;
            cursor: pointer;
            position: relative;
            transition: background 0.3s ease;
            gap: 8px;
        }

        .user-profile:hover {
            background-color: #e6f4ea;
        }

        .user-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #007D14;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 16px;
        }

        .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            white-space: nowrap;
        }

        .dropdown-icon {
            font-size: 12px;
            color: #666;
            transition: transform 0.3s ease;
        }

        .user-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 120%;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            z-index: 999;
            min-width: 180px;
            overflow: hidden;
            animation: fadeIn 0.2s ease-out;
        }

        .user-dropdown a {
            display: block;
            padding: 12px 15px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
            transition: background 0.25s ease, padding-left 0.25s ease;
        }

        .user-dropdown a:hover {
            background: #f0f0f0;
            padding-left: 20px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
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
            text-shadow: none;
        }

        /* Professional Notification Button - Blue Bell like in the image */
        .notification-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #007D14; /* Blue color like in the image */
            border-radius: 50%;
            width: 60px;
            height: 60px;
            box-shadow: 0 4px 20px rgba(59, 130, 246, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            font-size: 24px;
            z-index: 1050;
            border: none;
            overflow: visible;
        }
        .notification-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(59, 130, 246, 0.5);
            background: #2563eb;
        }
        .notification-btn:active {
            transform: translateY(1px);
        }
        .notification-btn .bell-icon {
            position: relative;
            transition: transform 0.3s ease;
        }
        .notification-btn:hover .bell-icon {
            transform: rotate(15deg);
        }
        
        /* Notification Count Badge - Red circle like in the image */
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff0000; /* Red color like in the image */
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
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            border: 2px solid white;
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

        /* Professional Notification Panel */
        .notification-panel {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 380px;
            max-height: 500px;
            background: white;
            color: #333;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            z-index: 1200;
            transition: all 0.3s ease;
            display: none;
            opacity: 0;
            transform: translateY(20px);
            overflow: hidden;
        }
        .notification-panel.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }
        .notification-panel .panel-header {
            background: linear-gradient(135deg, #007D14, #00a51c);
            color: white;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notification-panel .panel-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }
        .notification-panel .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.2s ease;
        }
        .notification-panel .close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .notification-panel .panel-content {
            max-height: 400px;
            overflow-y: auto;
        }
        
        /* Enhanced Notification Item Style */
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            position: relative;
            transition: all 0.2s ease;
        }
        .notification-item:hover {
            background: #f8f8f8;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .notification-item.unread {
            background: #f0f7ff;
            border-left: 4px solid #007D14;
        }
        .notification-item.unread::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10px;
            width: 8px;
            height: 8px;
            background: #007D14;
            border-radius: 50%;
        }
        
        /* Court Badge Style */
        .court-badge {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(135deg, #007D14, #00a51c);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0, 125, 20, 0.2);
        }
        .court-badge i {
            margin-right: 6px;
            font-size: 12px;
        }
        
        .notification-message {
            padding-left: 0;
            font-size: 14px;
            line-height: 1.5;
            color: #333;
            margin-bottom: 8px;
        }
        
        .notification-date {
            color: #666;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 8px;
        }
        .notification-date i {
            font-size: 11px;
        }
        
        .notification-panel .empty-state {
            padding: 40px;
            text-align: center;
            color: #999;
        }
        .notification-panel .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
        }
        
        /* Mark all as read button */
        .mark-all-read {
            padding: 12px 15px;
            background: #f5f5f5;
            text-align: center;
            font-size: 13px;
            color: #007D14;
            cursor: pointer;
            transition: background 0.2s ease;
            font-weight: 500;
        }
        .mark-all-read:hover {
            background: #e8e8e8;
        }
        .mark-all-read.disabled {
            background: #f5f5f5;
            color: #9aa0a6;
            cursor: default;
            pointer-events: none;
        }
        
        /* Status indicator */
        .status-indicator {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Debug info - remove in production */
        .debug-info {
            position: fixed;
            top: 10px;
            left: 10px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-size: 12px;
            z-index: 9999;
        }
    </style>
    </head>
    <body>
    </div>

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

            <!-- User Profile with Icon -->
            <div class="user-profile" onclick="toggleUserDropdown()">
                <div class="user-icon"><i class="fas fa-user"></i></div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <i class="fas fa-chevron-down dropdown-icon"></i>
                <div class="user-dropdown" id="userDropdownMenu">
                    <a href="account_settings.php"><i class="fas fa-cog"></i> Account Settings</a>
                    <a href="history.php"><i class="fas fa-history"></i> History</a>
                    <a href="index.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    <section class="hero">
        <h1>Game On! Book Your Badminton Court Now!</h1>
        <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
    </section>

    <!-- Professional Notification Button - Blue Bell like in the image -->
    <button class="notification-btn" onclick="toggleNotification()" title="Notifications">
        <i class="fas fa-bell bell-icon <?= $has_new_notification ? 'bell-shake' : '' ?>"></i>
        <?php if ($unread_count > 0): ?>
            <span class="notification-count"><?= $unread_count ?></span>
        <?php endif; ?>
    </button>

    <!-- Professional Notification Panel -->
    <div class="notification-panel" id="notificationPanel">
        <div class="panel-header">
            <h3>Notifications</h3>
            <button class="close-btn" onclick="toggleNotification()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="panel-content">
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $notification): ?>
                    <?php 
                    $courtNumber = extractCourtFromMessage($notification['message']);
                    $notificationDate = extractDateFromMessage($notification['message']);
                    $notificationTime = extractTimeFromMessage($notification['message']);
                    $isUnreadItem = $hasIsRead ? (intval($notification['is_read']) === 0) : ($notification['status'] === 'unread');
                    ?>
                    <div class="notification-item <?= $isUnreadItem ? 'unread' : '' ?>">
                        <?php if ($courtNumber): ?>
                            <div class="court-badge">
                                <i class="fas fa-table-tennis-paddle-ball"></i>
                                Court <?= htmlspecialchars($courtNumber) ?>
                            </div>
                        <?php endif; ?>
                        <div class="notification-message">
                            <?= htmlspecialchars($notification['message']) ?>
                            <?php 
                            // Add status indicator
                            if (stripos($notification['message'], 'confirmed') !== false) {
                                echo '<span class="status-indicator status-confirmed">Confirmed</span>';
                            } elseif (stripos($notification['message'], 'pending') !== false) {
                                echo '<span class="status-indicator status-pending">Pending</span>';
                            } elseif (stripos($notification['message'], 'cancelled') !== false || stripos($notification['message'], 'canceled') !== false) {
                                echo '<span class="status-indicator status-cancelled">Cancelled</span>';
                            }
                            ?>
                        </div>
                        <div class="notification-date">
                            <i class="far fa-calendar"></i> 
                            <?php 
                            if ($notificationDate) {
                                echo date('F j, Y', strtotime($notificationDate));
                            } else {
                                echo date('F j, Y', strtotime($notification['created_at']));
                            }
                            ?>
                            <?php if ($notificationTime): ?>
                                <i class="far fa-clock"></i> <?= htmlspecialchars($notificationTime) ?>
                            <?php else: ?>
                                <i class="far fa-clock"></i> <?= date('g:i A', strtotime($notification['created_at'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="mark-all-read <?= $unread_count > 0 ? '' : 'disabled' ?>" onclick="markNotificationsRead()">
                    <?php if ($unread_count > 0): ?>
                        <i class="fas fa-check-double"></i> Mark all as read
                    <?php else: ?>
                        <i class="fas fa-check"></i> All caught up
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications at this time</p>
                    <small>You'll see updates about your bookings here</small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function toggleNotification() {
        var panel = document.getElementById("notificationPanel");
        if (panel.classList.contains("active")) {
            panel.classList.remove("active");
            setTimeout(() => {
                panel.style.display = "none";
            }, 300);
        } else {
            panel.style.display = "block";
            setTimeout(() => {
                panel.classList.add("active");
            }, 10);
        }
    }

    function markNotificationsRead() {
        // Guard: ignore clicks if button is disabled
        const btn = document.querySelector('.mark-all-read');
        if (btn && btn.classList.contains('disabled')) {
            return;
        }
        fetch("mark_notifications_read.php", { method: "POST" })
            .then(response => response.text())
            .then(() => {
                // Remove bell shake and notification count
                document.querySelector('.bell-icon').classList.remove('bell-shake');
                const countBadge = document.querySelector('.notification-count');
                if (countBadge) countBadge.remove();
                
                // Mark all notifications as read in UI
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });
                
                // Disable "Mark all as read" button and update text
                const markAllBtn = document.querySelector('.mark-all-read');
                if (markAllBtn) {
                    markAllBtn.classList.add('disabled');
                    markAllBtn.innerHTML = '<i class="fas fa-check"></i> All caught up';
                }
            });
    }

    document.addEventListener("click", function(event) {
        var panel = document.getElementById("notificationPanel");
        var button = document.querySelector(".notification-btn");
        if (!panel.contains(event.target) && !button.contains(event.target)) {
            panel.classList.remove("active");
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