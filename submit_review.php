<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

// 1. Verify booking belongs to user and has ended
$stmt = $conn->prepare("
    SELECT b.id, b.court_id, b.end_time, b.date, c.court_name
    FROM bookings b
    JOIN courts c ON b.court_id = c.id
    WHERE b.id = ? AND b.user_id = ? AND b.status = 'Confirmed'
");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    echo "<p style='color:red;'>Invalid booking or you are not allowed to review this booking.</p>";
    exit();
}

// Check if booking has ended
$booking_end = strtotime($booking['date'] . ' ' . $booking['end_time']);
if (time() < $booking_end) {
    echo "<p style='color:red;'>You can only review after your booking has ended.</p>";
    exit();
}

// Prevent duplicate review for this booking
$stmt = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND booking_id = ?");
$stmt->bind_param("ii", $user_id, $booking_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo "<p style='color:green;'>You have already submitted a review for this booking.</p>";
    echo "<a href='my_bookings.php'>Back to My Bookings</a>";
    exit();
}
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    $court_id = $booking['court_id'];

    $stmt = $conn->prepare("INSERT INTO reviews (user_id, court_id, booking_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiis", $user_id, $court_id, $booking_id, $rating, $comment);
    if ($stmt->execute()) {
        header("Location: my_bookings.php");
        exit();
    } else {
        $error = "Failed to submit review. Please try again.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Review</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .review-container {
            background: #fff;
            max-width: 400px;
            margin: 60px auto;
            padding: 30px 30px 20px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
        }
        h2 { text-align: center; color: #007D14; }
        .form-group { margin-bottom: 18px; }
        label { font-weight: bold; }
        select, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 7px;
            border: 1px solid #ccc;
            font-size: 15px;
        }
        textarea { resize: vertical; min-height: 70px; }
        button {
            width: 100%;
            background: #007D14;
            color: #fff;
            border: none;
            padding: 12px;
            border-radius: 7px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover { background: #005f0e; }
        .error { color: red; text-align: center; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="review-container">
        <h2>Review for <?= htmlspecialchars($booking['court_name']) ?></h2>
        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label for="rating">Rating:</label>
                <select name="rating" id="rating" required>
                    <option value="">-- Select --</option>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Average</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Terrible</option>
                </select>
            </div>
            <div class="form-group">
                <label for="comment">Comment:</label>
                <textarea name="comment" id="comment" placeholder="Share your experience..." required></textarea>
            </div>
            <button type="submit">Submit Review</button>
        </form>
        <div style="text-align:center;margin-top:15px;">
            <a href="my_bookings.php" style="color:#007D14;">&larr; Back to My Bookings</a>
        </div>
    </div>
</body>
</html>
