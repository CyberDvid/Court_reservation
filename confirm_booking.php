<?php
session_start();
include 'config.php';

// ✅ Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "error: You must be logged in to make a booking.";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ✅ Retrieve form data
    $fullname      = $_POST['fullname'];
    $contact       = $_POST['contact'];
    $date          = $_POST['date'];
    $start_time    = $_POST['start_time']; // <-- This is now correct
    $end_time      = $_POST['end_time'];   // <-- This is now correct
    $people        = $_POST['people'];
    $payment       = $_POST['payment'];
    $court_id      = isset($_POST['court_id']) ? intval($_POST['court_id']) : 0;

    // ✅ Validate court ID
    if ($court_id <= 0) {
        echo "error: Invalid court selection. Please try again.";
        exit();
    }

    // ✅ Convert payment method to database-friendly value
    $payment_method = ($payment === 'gcash') ? 'GCash' : 'Onsite';

    // ✅ Validate start and end times
    if (!$start_time || !$end_time) {
        echo "error: Start time and end time are required.";
        exit();
    }

    $start = strtotime($start_time);
    $end   = strtotime($end_time);

    if ($end <= $start) {
        echo "error: End time must be after start time.";
        exit();
    }

    // ✅ Calculate hours and total payment
    $hours = ($end - $start) / 3600;
    $rate_per_hour = 150;
    $total_payment = $hours * $rate_per_hour;

    // ✅ Get logged-in user ID
    $user_id = $_SESSION['user_id'];

    // ✅ Validate user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo "error: Invalid user. Please log in again.";
        exit();
    }
    $stmt->close();

    // ✅ Get reference number from form
    $reference_no = isset($_POST['reference_no']) && !empty($_POST['reference_no']) 
        ? $_POST['reference_no'] 
        : null;

    // ✅ Validate reference number (for GCash)
    if ($payment_method === 'GCash') {
        if (!$reference_no) {
            echo "error: Please enter your GCash reference number.";
            exit();
        }

        // ✅ Check if reference number already exists
        $check_sql = "SELECT id FROM payments WHERE reference_no = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $reference_no);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            echo "error: This GCash reference number is already used. Please enter a different one.";
            exit();
        }
        $check_stmt->close();
    }

    // ✅ Check for overlapping bookings
    $overlap_sql = "SELECT id FROM bookings 
                    WHERE court_id = ? 
                    AND date = ? 
                    AND NOT (end_time <= ? OR start_time >= ?)";
    $overlap_stmt = $conn->prepare($overlap_sql);
    $overlap_stmt->bind_param("isss", $court_id, $date, $start_time, $end_time);
    $overlap_stmt->execute();
    $overlap_result = $overlap_stmt->get_result();

    if ($overlap_result->num_rows > 0) {
        echo "error: This court is already booked for the selected time. Please choose a different time.";
        exit();
    }
    $overlap_stmt->close();

    // ✅ Insert booking with reference_no
    $stmt = $conn->prepare("
        INSERT INTO bookings (
            user_id, court_id, fullname, contact_number, date,
            start_time, end_time, hours, players, payment_method,
            total_payment, status, reference_no
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)
    ");
    $stmt->bind_param(
        "iissssiissds",
        $user_id,
        $court_id,
        $fullname,
        $contact,
        $date,
        $start_time,
        $end_time,
        $hours,
        $people,
        $payment_method,
        $total_payment,
        $reference_no
    );

    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;
        $stmt->close();

        // ✅ Booking status (default to Pending)
        $booking_status = 'Pending';
        if (isset($_POST['booking_status'])) {
            $booking_status = $_POST['booking_status'];

            // ✅ Update booking status
            $update_stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $update_stmt->bind_param("si", $booking_status, $booking_id);
            $update_stmt->execute();
            $update_stmt->close();
        }

        // ✅ Payment status
        $payment_status = ($booking_status === 'Confirmed') ? 'Confirmed' : 'Pending';

        // ✅ Insert payment with reference number
        $stmt2 = $conn->prepare("
            INSERT INTO payments (
                booking_id, user_id, amount, payment_method, reference_no, status
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param(
            "iidsss",
            $booking_id,
            $user_id,
            $total_payment,
            $payment_method,
            $reference_no,
            $payment_status
        );
        $stmt2->execute();
        $stmt2->close();

        // ✅ Success: Return success message
        echo "success: Your booking has been submitted. Please wait for confirmation.";
    } else {
        // Error: Display an error message
        echo "error: An error occurred while processing your booking. Please try again.";
    }

    $stmt->close();
}
?>