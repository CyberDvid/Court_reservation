<?php
session_start();
include 'config.php';

// Check if admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Set timezone to Asia/Manila (Philippines)
date_default_timezone_set('Asia/Manila');

// Courts in Use: Confirmed bookings currently active
$in_use_sql = "SELECT COUNT(*) as count FROM bookings 
                WHERE status = 'Confirmed' 
                AND start_time <= NOW() 
                AND end_time >= NOW()";
$in_use_result = $conn->query($in_use_sql);
$in_use_row = $in_use_result->fetch_assoc();
$courts_in_use = $in_use_row['count'];

// Ended Sessions: Confirmed bookings that ended in the past
$ended_sql = "SELECT COUNT(*) as count FROM bookings 
              WHERE status = 'Confirmed' 
              AND end_time < NOW()";
$ended_result = $conn->query($ended_sql);
$ended_row = $ended_result->fetch_assoc();
$ended_sessions = $ended_row['count'];

// Confirmed Bookings: All confirmed (active + future)
$confirmed_sql = "SELECT COUNT(*) as count FROM bookings 
                  WHERE status = 'Confirmed'";
$confirmed_result = $conn->query($confirmed_sql);
$confirmed_row = $confirmed_result->fetch_assoc();
$confirmed_bookings = $confirmed_row['count'];

echo json_encode([
    'courts_in_use' => $courts_in_use,
    'ended_sessions' => $ended_sessions,
    'confirmed_bookings' => $confirmed_bookings
]);
?>