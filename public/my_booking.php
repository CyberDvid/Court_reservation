<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// I-connect sa database
require_once 'db_connect.php';
$user_id = $_SESSION['user_id'];

// Kuhaa tanan nga bookings sa user
$stmt = $pdo->prepare("
    SELECT b.*, c.court_name 
    FROM bookings b 
    JOIN courts c ON b.court_id = c.id 
    WHERE b.user_id = ? 
    ORDER BY b.date DESC, b.start_time DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .booking-card {
            border: 1px solid #ddd;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            background: #fafafa;
        }
        .booking-card h3 {
            margin-top: 0;
            color: #007D14;
        }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #FF9800;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 10px;
        }
        .btn:hover {
            background: #e68a00;
        }
        .reviewed {
            color: green;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>My Bookings</h2>

        <?php if (empty($bookings)): ?>
            <p>You have no bookings yet.</p>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <div class="booking-card">
                    <h3><?= htmlspecialchars($booking['court_name']) ?></h3>
                    <p><strong>Date:</strong> <?= $booking['date'] ?></p>
                    <p><strong>Time:</strong> <?= $booking['start_time'] ?> - <?= $booking['end_time'] ?></p>
                    <p><strong>Status:</strong> 
                        <span style="color: 
                            <?= $booking['status'] === 'Confirmed' ? 'green' : 
                               ($booking['status'] === 'Cancelled' ? 'red' : 'orange') ?>;">
                            <?= $booking['status'] ?>
                        </span>
                    </p>
                    <p><strong>Total Payment:</strong> ₱<?= number_format($booking['total_payment'], 2) ?></p>

                    <?php if ($booking['status'] === 'Confirmed'): ?>
                        <?php
                        $now = new DateTime();
                        $end_time = new DateTime($booking['date'] . ' ' . $booking['end_time']);
                        if ($now > $end_time):
                            // Check if already reviewed
                            $reviewed = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ? AND user_id = ?");
                            $reviewed->execute([$booking['id'], $user_id]);
                            if ($reviewed->fetch()):
                                echo '<p class="reviewed">✅ You have already reviewed this booking.</p>';
                            else:
                                echo '<a href="review.php?booking_id=' . $booking['id'] . '" class="btn">Write a Review</a>';
                            endif;
                        else:
                            echo '<p>Review available after your booking ends.</p>';
                        endif;
                    endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <a href="booking.php" style="display: inline-block; margin-top: 20px; color: #007D14; text-decoration: none;">← Back to Courts</a>
    </div>
</body>
</html>