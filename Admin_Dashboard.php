<?php
session_start();
include 'bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    $_SESSION['error_message'] = "You do not have permission to access the Admin Dashboard.";
    header("Location: dashboard.php");
    exit();
}
date_default_timezone_set('Asia/Manila');
 $sql_bookings = "SELECT 
    b.id, 
    b.fullname, 
    b.contact_number, 
    c.court_name, 
    b.date, 
    b.start_time, 
    b.end_time, 
    b.hours, 
    b.players, 
    b.payment_method,
    b.reference_no,
    b.total_payment, 
    b.status 
FROM bookings b
JOIN courts c ON b.court_id = c.id
ORDER BY b.created_at DESC";
 $result_bookings = $conn->query($sql_bookings);
if (!$result_bookings) {
    die("Query failed: " . $conn->error);
}
 $sql_users = "SELECT first_name, middle_name, last_name, contact_number, username, status, created_at 
              FROM users 
              WHERE user_type != 'admin'
              ORDER BY created_at DESC";
 $result_users = $conn->query($sql_users);
 $date_query = "SELECT DISTINCT date FROM bookings ORDER BY date DESC";
 $date_result = $conn->query($date_query);
 $selected_date = isset($_GET['date']) ? $_GET['date'] : '';
if ($selected_date !== '') {
    $sql_trans = "SELECT 
                    b.fullname, 
                    b.contact_number, 
                    c.court_name, 
                    b.date, 
                    b.start_time, 
                    b.end_time, 
                    b.hours, 
                    b.players AS `Number_of_Players`, 
                    b.payment_method, 
                    b.total_payment, 
                    b.status,
                    b.reference_no
                FROM bookings b
                JOIN courts c ON b.court_id = c.id
                WHERE b.date = ?";
    $stmt = $conn->prepare($sql_trans);
    $stmt->bind_param("s", $selected_date);
    $stmt->execute();
    $result_transactions = $stmt->get_result();
    $stmt->close();
} else {
    $sql_trans = "SELECT 
                    b.fullname, 
                    b.contact_number, 
                    c.court_name, 
                    b.date, 
                    b.start_time, 
                    b.end_time, 
                    b.hours, 
                    b.players AS `Number_of_Players`, 
                    b.payment_method, 
                    b.total_payment, 
                    b.status,
                    b.reference_no
                FROM bookings b
                JOIN courts c ON b.court_id = c.id
                ORDER BY b.date DESC, b.start_time DESC";
    $result_transactions = $conn->query($sql_trans);
}
 $in_use_sql = "SELECT COUNT(*) as count FROM bookings 
                WHERE status = 'Confirmed' 
                AND start_time <= NOW() 
                AND end_time >= NOW()";
 $in_use_result = $conn->query($in_use_sql);
 $in_use_row = $in_use_result->fetch_assoc();
 $courts_in_use = $in_use_row['count'];
 $ended_sql = "SELECT COUNT(*) as count FROM bookings 
              WHERE status = 'Confirmed' 
              AND end_time < NOW()";
 $ended_result = $conn->query($ended_sql);
 $ended_row = $ended_result->fetch_assoc();
 $ended_sessions = $ended_row['count'];
 $confirmed_sql = "SELECT COUNT(*) as count FROM bookings 
                  WHERE status = 'Confirmed'";
 $confirmed_result = $conn->query($confirmed_sql);
 $confirmed_row = $confirmed_result->fetch_assoc();
 $confirmed_bookings = $confirmed_row['count'];
 $chart_sql = "SELECT 
                DATE(date) as booking_date,
                COUNT(*) as total_bookings,
                SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status IN ('Confirmed', 'Cancelled') THEN 1 ELSE 0 END) as completed
              FROM bookings 
              GROUP BY DATE(date)
              ORDER BY booking_date DESC
              LIMIT 12";
 $chart_result = $conn->query($chart_sql);
 $dates = [];
 $confirmed = [];
 $completed = [];
while ($row = $chart_result->fetch_assoc()) {
    $dates[] = $row['booking_date'];
    $confirmed[] = $row['confirmed'];
    $completed[] = $row['completed'];
}
 $dates = array_reverse($dates);
 $confirmed = array_reverse($confirmed);
 $completed = array_reverse($completed);

// Revenue overview (this week)
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));
$week_earnings = 0;
$week_paid_count = 0;
$rev_sql = "SELECT COALESCE(SUM(total_payment),0) AS earnings, COUNT(*) AS cnt FROM bookings WHERE status = 'Confirmed' AND date BETWEEN ? AND ?";
$stmt = $conn->prepare($rev_sql);
$stmt->bind_param("ss", $weekStart, $weekEnd);
$stmt->execute();
$rev_res = $stmt->get_result();
if ($rev_row = $rev_res->fetch_assoc()) {
    $week_earnings = (float)$rev_row['earnings'];
    $week_paid_count = (int)$rev_row['cnt'];
}
$stmt->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $conn->real_escape_string($_POST['status']);
    $user_sql = "SELECT user_id FROM bookings WHERE id = ?";
    $stmt = $conn->prepare($user_sql);
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $user_result = $stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    $stmt->close();
    $user_id = $user_data['user_id'];
    $update_sql = "UPDATE bookings SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $new_status, $booking_id);
    $stmt->execute();
    $stmt->close();
    $notif_message = "";
    if ($new_status === 'Confirmed') {
        $notif_message = "Your booking has been approved!";
    } elseif ($new_status === 'Cancelled') {
        $notif_message = "Your booking has been cancelled.";
    } elseif ($new_status === 'Pending') {
        $notif_message = "Your booking is pending.";
    }
    if ($notif_message !== "") {
        $notif_status = "unread";
        $insert_notif_sql = "INSERT INTO notifications (user_id, message, status) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_notif_sql);
        $stmt->bind_param("iss", $user_id, $notif_message, $notif_status);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: Admin_Dashboard.php?tab=booking");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $name = $conn->real_escape_string($_POST['event_name']);
    $date = $conn->real_escape_string($_POST['event_date']);
    $start_time = $conn->real_escape_string($_POST['start_time']);
    $end_time = $conn->real_escape_string($_POST['end_time']);
    $type = $conn->real_escape_string($_POST['event_type']);
    $description = $conn->real_escape_string($_POST['event_description']);
    if (!$name || !$date || !$start_time || !$end_time || !$type) {
        $_SESSION['error_message'] = "⚠️ Please fill all required fields!";
        header("Location: admin_dashboard.php?tab=event");
        exit();
    }
    $start = strtotime($start_time);
    $end = strtotime($end_time);
    if ($end <= $start) {
        $_SESSION['error_message'] = "⚠️ End time must be after start time.";
        header("Location: admin_dashboard.php?tab=event");
        exit();
    }
    $sql = "INSERT INTO events (name, event_date, start_time, end_time, type, description) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $name, $date, $start_time, $end_time, $type, $description);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Event created successfully!";
    } else {
        $_SESSION['error_message'] = " Error creating event. Please try again.";
    }
    $stmt->close();
    header("Location: Admin_Dashboard.php?tab=event&event_tab=event-participants");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participant_action']) && isset($_POST['participant_id'])) {
    $participant_id = intval($_POST['participant_id']);
    $action = $_POST['participant_action'];

    // Fetch participant user and event info for notification
    $info_sql = "SELECT ep.user_id, e.name AS event_name FROM event_participants ep JOIN events e ON ep.event_id = e.id WHERE ep.id = ?";
    $stmt = $conn->prepare($info_sql);
    $stmt->bind_param("i", $participant_id);
    $stmt->execute();
    $info_res = $stmt->get_result();
    $participant_info = $info_res ? $info_res->fetch_assoc() : null;
    $stmt->close();

    if ($action === 'approved') {
        $update_status = 'Approved';
    } elseif ($action === 'reject') {
        $update_status = 'Rejected';
    } elseif ($action === 'remove') {
        $delete_sql = "DELETE FROM event_participants WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $participant_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success_message'] = "Participant removed successfully.";
        header("Location: admin_dashboard.php?tab=event");
        exit();
    } else {
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: admin_dashboard.php?tab=event");
        exit();
    }

    if (in_array($action, ['approved', 'reject'])) {
        $update_sql = "UPDATE event_participants SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $update_status, $participant_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success_message'] = "Participant " . ($action === 'approved' ? 'approved' : 'rejected') . " successfully.";

        // Insert notification for the participant
        if ($participant_info && !empty($participant_info['user_id'])) {
            $notif_user_id = intval($participant_info['user_id']);
            $event_name = $participant_info['event_name'] ?? 'the event';
            if ($action === 'approved') {
                $notif_message = "Your participation in '" . $event_name . "' has been approved.";
            } else {
                $notif_message = "Your participation in '" . $event_name . "' has been rejected.";
            }
            $notif_status = "unread";
            $insert_notif_sql = "INSERT INTO notifications (user_id, message, status) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($insert_notif_sql);
            $stmt->bind_param("iss", $notif_user_id, $notif_message, $notif_status);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: admin_dashboard.php?tab=event");
    exit();
}
 $events_sql = "SELECT * FROM events ORDER BY event_date DESC, start_time DESC";
 $events_result = $conn->query($events_sql);
 $participants_sql = "SELECT 
    ep.id,
    ep.event_id,
    ep.user_id,
    ep.contact_number,
    ep.category,
    ep.entry_type,
    ep.team_name,
    ep.status,
    ep.joined_at,
    e.name as event_name,
    CONCAT(u.first_name, ' ', u.last_name) as participant_name
    FROM event_participants ep
    JOIN events e ON ep.event_id = e.id
    JOIN users u ON ep.user_id = u.id
    ORDER BY ep.joined_at DESC";
 $participants_result = $conn->query($participants_sql);
function formatDateOnly($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return htmlspecialchars($dt);
    return date('Y-m-d', $ts);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --primary-dark: #007D14;
        --primary-light: #00C853;
        --bg-dark: #0A1F1C;
        --text-light: #FFFFFF;
        --card-bg: rgba(255, 255, 255, 0.95);
        --shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: var(--bg-dark);
        color: #333;
        min-height: 100vh;
    }
    .sidebar {
        width: 240px;
        background: var(--primary-dark);
        color: var(--text-light);
        height: 100vh;
        position: fixed;
        padding: 20px 0;
        box-shadow: var(--shadow);
    }
    .logo {
        text-align: center;
        font-size: 22px;
        font-weight: bold;
        margin-bottom: 30px;
        padding: 0 10px;
    }
    .sidebar a {
        display: block;
        color: white;
        padding: 12px 25px;
        text-decoration: none;
        font-size: 16px;
        transition: all 0.3s;
    }
    .sidebar a:hover, .sidebar a.active {
        background: rgba(255, 255, 255, 0.15);
    }
    .nav-item {
        position: relative;
        width: 100%;
    }
    .nav-item a {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .dropdown-menu {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background-color: #006410;
        box-shadow: var(--shadow);
        z-index: 1000;
    }
    .nav-item:hover .dropdown-menu {
        display: block;
    }
    .dropdown-menu a {
        padding: 12px 25px;
        font-size: 14px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    .main {
        margin-left: 240px;
        padding: 20px;
    }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    .header h1 {
        color: var(--primary-dark);
        font-size: 28px;
    }
    
    /* User Profile Dropdown Styles */
    .user-profile {
        display: flex;
        align-items: center;
        background-color: white;
        border-radius: 20px;
        padding: 6px 12px;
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
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    .stat-card {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: var(--shadow);
        border-top: 4px solid var(--primary-light);
    }
    .stat-card h3 {
        font-size: 28px;
        margin-bottom: 8px;
        color: var(--primary-dark);
    }
    .stat-card p {
        font-size: 15px;
        color: #555;
    }
    .table-container {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
        display: none;
    }
    .table-container.active {
        display: block;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        padding: 14px 12px;
        text-align: center;
        border-bottom: 1px solid #ddd;
    }
    th {
        background: var(--primary-dark);
        color: white;
        font-weight: 600;
    }
    tr:hover {
        background: #f9f9f9;
    }
    select {
        padding: 6px 10px;
        font-size: 14px;
        border: 1px solid #ccc;
        border-radius: 5px;
        cursor: pointer;
    }
    .filter-container {
        text-align: right;
        margin-bottom: 15px;
        color: #333;
    }
    .chart-container {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 25px;
        width:600px;
        height: 600px;
    }
    .dash-row {
        display: flex;
        gap: 50px;
        justify-content: space-between;
        align-items: stretch;
        margin-top: 10px;
    }
    .revenue-box {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
        width: 600px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 10px;
        border-left: 4px solid var(--primary-dark);
    }
    .revenue-box h3 {
        color: var(--primary-dark);
        font-size: 20px;
        margin-bottom: 8px;
    }
    .revenue-metric {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: rgba(0,0,0,0.02);
        border-radius: 8px;
        padding: 10px 12px;
        font-weight: 600;
        color: #333;
    }
    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
    .chart-header h3 {
        color: var(--primary-dark);
        font-size: 20px;
    }
    .chart-stats {
        font-size: 14px;
        color: #555;
    }
    .dashboard-layout {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }
    .widget-column {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
    }
    .modal {
        display: none;
        position: fixed;
        z-index: 999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
    }
    .modal-content {
        background-color: white;
        padding: 25px;
        border-radius: 10px;
        text-align: center;
        width: 300px;
        box-shadow: 0 0 15px rgba(0,0,0,0.3);
    }
    .modal-btns {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-top: 20px;
    }
    .modal-btns button {
        padding: 8px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
    }
    .confirm-logout {
        background-color: #e60000;
        color: white;
    }
    .cancel-btn {
        background-color: #ccc;
    }
    @media (max-width: 768px) {
        .sidebar { width: 70px; }
        .sidebar .logo span, .sidebar a span { display: none; }
        .sidebar .logo, .sidebar a { justify-content: center; font-size: 20px; }
        .main { margin-left: 70px; }
        .stats-grid { grid-template-columns: 1fr; }
    }
    .event-form {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }
    .event-form h2 {
        color: var(--primary-dark);
        font-size: 24px;
        margin-bottom: 20px;
        text-align: center;
    }
    .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 15px;
    }
    .form-group label {
        font-weight: bold;
        margin-bottom: 5px;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 16px;
    }
    .two-columns {
        display: flex;
        gap: 15px;
    }
    .two-columns .form-group {
        width: 48%;
    }
    .event-btn {
        background: var(--primary-dark);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 16px;
        width: 100%;
        font-weight: bold;
        transition: all 0.3s;
    }
    .event-btn:hover {
        background: #005f0e;
        transform: scale(1.03);
    }
    .event-table {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }
    .event-table h2 {
        color: var(--primary-dark);
        font-size: 24px;
        margin-bottom: 20px;
        text-align: center;
    }
    .notification {
        padding: 10px;
        margin: 10px 0;
        border-radius: 5px;
        text-align: center;
        font-weight: bold;
    }
    .notification.success {
        background: #d4edda;
        color: #155724;
    }
    .notification.error {
        background: #f8d7da;
        color: #721c24;
    }
    .dropdown {
        position: relative;
        display: inline-block;
        width: 100%;
    }
    .dropdown-content {
        display: none;
        position: absolute;
        left: 100%;
        top: 0;
        background-color: #005f0e;
        min-width: 160px;
        box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
        z-index: 1;
        border-radius: 0 5px 5px 0;
    }
    .dropdown:hover .dropdown-content {
        display: block;
    }
    .action-buttons {
        display: flex;
        gap: 5px;
        justify-content: center;
    }
    .btn {
        padding: 5px 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        color: white;
        transition: all 0.2s;
    }

    .btn:hover {
        transform: translateY(-1px);
    }
    .btn-approved {
        background: #28a745;
    }
    .btn-reject {
        background: #ffc107;
        color: black;
    }
    .btn-remove {
        background: #dc3545;
    }
    tbody tr {
        display: table-row;
    }
    tbody tr.hidden {
        display: none;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function switchTab(tabName) {
        document.querySelectorAll('.table-container').forEach(section => {
            section.classList.remove('active');
        });
        document.getElementById(tabName).classList.add('active');
        history.pushState(null, '', '?tab=' + tabName);
    }
    function updateStatus(selectElement, bookingId) {
        document.getElementById('status-form-' + bookingId).submit();
    }
    function switchEventTab(tabName) {
        document.querySelectorAll('.event-section').forEach(section => {
            section.style.display = 'none';
        });
        const el = document.getElementById(tabName);
        if (el) {
            el.style.display = 'block';
        } else {
            const fallback = document.getElementById('view-events');
            if (fallback) fallback.style.display = 'block';
        }
    }
    
    function toggleUserDropdown() {
        var menu = document.getElementById("userDropdownMenu");
        menu.style.display = (menu.style.display === "block") ? "none" : "block";
    }
    
    window.addEventListener('load', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab') || 'dashboard';
        switchTab(tab);
        if (tab === 'event') {
            const eventTab = urlParams.get('event_tab') || 'view-events';
            switchEventTab(eventTab);
        }
    });
    
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            const ctx = document.getElementById('reservationChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($dates); ?>,
                    datasets: [
                        {
                            label: 'Confirmed Bookings',
                            data: <?= json_encode($confirmed); ?>,
                            borderColor: '#007D14',
                            backgroundColor: 'rgba(0, 125, 20, 0.1)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Completed Sessions',
                            data: <?= json_encode($completed); ?>,
                            borderColor: '#FF6600',
                            backgroundColor: 'rgba(255, 102, 0, 0.1)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: true },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    },
                    animation: {
                        duration: 1500,
                        easing: 'easeOutQuart'
                    }
                }
            });
        }, 500);
        
        // Close dropdown when clicking outside
        document.addEventListener("click", function(event) {
            var dropdown = document.getElementById("userDropdownMenu");
            var profile = document.querySelector(".user-profile");
            if (dropdown && profile && !profile.contains(event.target)) {
                dropdown.style.display = "none";
            }
        });
    });
</script>
</head>
<body>
<aside class="sidebar">
    <div class="logo"><i class="fas fa-shuttlecock"></i> <span>BADMINTON</span></div>
    <a href="#" onclick="switchTab('dashboard'); return false;" id="link-dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
<div class="nav-item">
    <a href="#" onclick="switchTab('event'); switchEventTab('view-events'); return false;" id="link-event">
        <i class="fas fa-calendar-alt" style="width:2px; text-align:center;"></i>
        <span style="margin-left:8px;">Events</span>
    </a>
    <div class="dropdown-menu">
        <a href="#" onclick="switchTab('event'); switchEventTab('create-event'); return false();">
            <i class="fas fa-plus" style="width:16px; text-align:center;"></i>
            <span style="margin-left:8px;">Create Event</span>
        </a>
        <a href="#" onclick="switchTab('event'); switchEventTab('event-participants'); return false();">
            <i class="fas fa-users" style="width:16px; text-align:center;"></i>
            <span style="margin-left:8px;">Event Participants</span>
        </a>
    </div>
</div>    
    <a href="#" onclick="switchTab('booking'); return false;" id="link-booking"><i class="fas fa-book"></i> <span>Booking</span></a>
    <a href="#" onclick="switchTab('users'); return false;" id="link-users"><i class="fas fa-users"></i> <span>Registered Users</span></a>
    <a href="#" onclick="switchTab('transactions'); return false;" id="link-transactions"><i class="fas fa-receipt"></i> <span>Transaction History</span></a>
</aside>
<div class="main">
    <div class="header">
        <h1>ADMIN DASHBOARD</h1>
        
        <!-- User Profile Dropdown -->
        <div class="user-profile" onclick="toggleUserDropdown()">
            <div class="user-icon"><i class="fas fa-user"></i></div>
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <i class="fas fa-chevron-down dropdown-icon"></i>
            <div class="user-dropdown" id="userDropdownMenu">
                <a href="#"><i class="fas fa-cog"></i> Settings</a>
                <a href="index.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
    
    <div id="dashboard" class="table-container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?= $result_bookings ? $result_bookings->num_rows : 0 ?></h3>
                <p>New Bookings</p>
            </div>
            <div class="stat-card">
                <h3><?= $result_bookings ? $result_bookings->num_rows : 0 ?></h3>
                <p>Scheduled Courts</p>
            </div>
            <div class="stat-card">
                <h3><?= $courts_in_use ?></h3>
                <p>Courts in Use</p>
            </div>
            <div class="stat-card">
                <h3><?= $ended_sessions ?></h3>
                <p>Ended Sessions</p>
            </div>
        </div>
        <div class="dash-row">
            <div class="revenue-box">
                <h3>Revenue Overview (This Week)</h3>
                <div class="revenue-metric">
                    <span>Total Earnings</span>
                    <span>₱<?= number_format($week_earnings, 2) ?></span>
                </div>
                <div class="revenue-metric">
                    <span>Total Bookings Paid</span>
                    <span><?= $week_paid_count ?></span>
                </div>
            </div>
            <div class="chart-container">
            <div class="chart-header">
                <h3>Reservation Statistic</h3>
                <div class="chart-stats">
                    <strong><?= array_sum($confirmed) ?></strong> Confirmed | <strong><?= array_sum($completed) ?></strong> Completed
                </div>
            </div>
            <canvas id="reservationChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <div id="event" class="table-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="notification success">
                <?= htmlspecialchars($_SESSION['success_message']); ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="notification error">
                <?= htmlspecialchars($_SESSION['error_message']); ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <div id="view-events" class="event-section">
            <div class="event-table">
                <h2>UPCOMING EVENTS</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Type</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($events_result && $events_result->num_rows > 0): ?>
                            <?php while ($event = $events_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($event['name']); ?></td>
                                    <td><?= formatDateOnly($event['event_date']); ?></td>
                                    <td><?= date("h:i A", strtotime($event['start_time'])) ?></td>
                                    <td><?= date("h:i A", strtotime($event['end_time'])) ?></td>
                                    <td><?= htmlspecialchars($event['type']); ?></td>
                                    <td><?= htmlspecialchars($event['description']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No upcoming events.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div id="create-event" class="event-section" style="display: none;">
            <div class="event-form">
                <h2>Create New Event</h2>
                <form method="POST">
                    <input type="hidden" name="create_event" value="1">
                    <div class="form-group">
                        <label for="event_name">Event Name:</label>
                        <input type="text" id="event_name" name="event_name" required>
                    </div>
                    <div class="two-columns">
                        <div class="form-group">
                            <label for="event_date">Date:</label>
                            <input type="date" id="event_date" name="event_date" required>
                        </div>
                        <div class="form-group">
                            <label for="start_time">Start Time:</label>
                            <input type="time" id="start_time" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label for="end_time">End Time:</label>
                            <input type="time" id="end_time" name="end_time" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="event_type">Event Type:</label>
                        <select id="event_type" name="event_type" required>
                            <option value="" selected disabled>-- Select Type --</option>
                            <option value="Tournament">Tournament</option>
                            <option value="Training">Training</option>
                            <option value="Friendly Match">Friendly Match</option>
                            <option value="Fun/Community Event">Fun/Community Event</option>
                            <option value="Charity Tournament">Charity Tournament</option>
                            <option value="Training/Workshop">Training/Workshop</option>
                            <option value="Inter-school Tournament">Inter-school Tournament</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="event_description">Description:</label>
                        <textarea id="event_description" name="event_description" rows="4" placeholder="Enter event description..."></textarea>
                    </div>
                    <button type="submit" class="event-btn">Create Event</button>
                </form>
            </div>
        </div>
        
        <div id="event-participants" class="event-section" style="display: none;">
            <div class="event-table">
                <h2>Event Participants</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Contact Number</th>
                            <th>Category</th>
                            <th>Entry Type</th>
                            <th>Team Name</th>
                            <th>Event</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($participants_result && $participants_result->num_rows > 0): ?>
                            <?php while ($p = $participants_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['participant_name']) ?></td>
                                    <td><?= htmlspecialchars($p['contact_number']) ?></td>
                                    <td><?= htmlspecialchars($p['category']) ?></td>
                                    <td><?= htmlspecialchars($p['entry_type']) ?></td>
                                    <td><?= htmlspecialchars($p['team_name']) ?></td>
                                    <td><?= htmlspecialchars($p['event_name']) ?></td>
                                    <td><?= htmlspecialchars($p['status']) ?></td>
                                    <td>
                                        <form method="POST" id="participant-form-<?= $p['id']; ?>">
                                            <input type="hidden" name="participant_id" value="<?= $p['id']; ?>">
                                            <select name="participant_action" onchange="this.form.submit()">
                                                <option value="">-- Select --</option>
                                                <option value="approved" <?= ($p['status'] == 'Approved') ? 'selected' : ''; ?>>Approved</option>
                                                <option value="reject" <?= ($p['status'] == 'Rejected') ? 'selected' : ''; ?>>Reject</option>
                                                <option value="remove">Remove</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="8">No participants found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div id="booking" class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact Number</th>
                    <th>Court</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Hours</th>
                    <th>Players</th>
                    <th>Payment Method</th>
                    <th>Total Payment</th>
                    <th>Status</th>
                    <th>Reference No.</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                function formatTime($time) {
                    if (!$time) return '';
                    $dt = DateTime::createFromFormat('H:i:s', $time);
                    if ($dt === false) return $time;
                    return $dt->format('h:i A');
                }
                ?>
                <?php if ($result_bookings && $result_bookings->num_rows > 0): ?>
                    <?php while ($row = $result_bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['fullname']); ?></td>
                            <td><?= htmlspecialchars($row['contact_number']); ?></td>
                            <td><?= htmlspecialchars($row['court_name']); ?></td>
                            <td><?= formatDateOnly($row['date']); ?></td>
                            <td><?= formatTime($row['start_time']) ?></td>
                            <td><?= formatTime($row['end_time']) ?></td>
                            <td><?= htmlspecialchars($row['hours']); ?> hrs</td>
                            <td><?= htmlspecialchars($row['players']); ?></td>
                            <td><?= htmlspecialchars($row['payment_method']); ?></td>
                            <td>₱<?= number_format($row['total_payment'], 2); ?></td>
                            <td><?= htmlspecialchars($row['status']); ?></td>
                            <td><?= htmlspecialchars($row['reference_no']); ?></td>
                            <td>
                                <form method="POST" id="status-form-<?= $row['id']; ?>">
                                    <input type="hidden" name="booking_id" value="<?= $row['id']; ?>">
                                    <select name="status" onchange="updateStatus(this, <?= $row['id']; ?>)">
                                        <option value="Pending" <?= ($row['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Confirmed" <?= ($row['status'] == 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="Cancelled" <?= ($row['status'] == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="13">No bookings found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div id="users" class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Contact Number</th>
                    <th>Username</th>
                    <th>Status</th>
                    <th>Date Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_users && $result_users->num_rows > 0): ?>
                    <?php while ($user = $result_users->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']); ?></td>
                            <td><?= htmlspecialchars($user['contact_number']); ?></td>
                            <td><?= htmlspecialchars($user['username']); ?></td>
                            <td><?= htmlspecialchars($user['status']); ?></td>
                            <td><?= htmlspecialchars($user['created_at']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No registered users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div id="transactions" class="table-container">
        <div class="filter-container">
            <form method="GET" action="admin_dashboard.php">
                <input type="hidden" name="tab" value="transactions">
                <label for="date">Filter by Date:</label>
                <select name="date" id="date" onchange="this.form.submit()">
                    <option value="">-- All Dates --</option>
                    <?php 
                    $date_result->data_seek(0);
                    while ($date_row = $date_result->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($date_row['date']); ?>" 
                            <?= ($selected_date == $date_row['date']) ? 'selected' : ''; ?>>
                            <?= formatDateOnly($date_row['date']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact Number</th>
                    <th>Court</th>
                    <th>Date</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Hours</th>
                    <th>Players</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_transactions && $result_transactions->num_rows > 0): ?>
                    <?php while ($row = $result_transactions->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['fullname']); ?></td>
                            <td><?= htmlspecialchars($row['contact_number']); ?></td>
                            <td><?= htmlspecialchars($row['court_name']); ?></td>
                            <td><?= formatDateOnly($row['date']); ?></td>
                            <td><?= date("h:i A", strtotime($row['start_time'])) ?></td>
                            <td><?= date("h:i A", strtotime($row['end_time'])) ?></td>
                            <td><?= htmlspecialchars($row['hours']); ?> hrs</td>
                            <td><?= htmlspecialchars($row['Number_of_Players']); ?></td>
                            <td><?= htmlspecialchars($row['payment_method']); ?></td>
                            <td>₱<?= number_format($row['total_payment'], 2); ?></td>
                            <td><?= htmlspecialchars($row['status']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="11">No transactions found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>