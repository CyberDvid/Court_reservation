<?php
include 'config.php'; // Or use db_connect.php if that's your DB connection file

$court_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($court_id <= 0) {
    echo "<p>Invalid court selected.</p>";
    exit;
}

// Fetch court details
$stmt = $conn->prepare("SELECT court_name, open_time, close_time, status FROM courts WHERE id = ?");
$stmt->bind_param("i", $court_id);
$stmt->execute();
$stmt->bind_result($court_name, $open_time, $close_time, $status);
if (!$stmt->fetch()) {
    echo "<p>Court not found.</p>";
    exit;
}
$stmt->close();

// Fetch average rating
$stmt = $conn->prepare("SELECT AVG(rating) FROM reviews WHERE court_id = ?");
$stmt->bind_param("i", $court_id);
$stmt->execute();
$stmt->bind_result($avg_rating);
$stmt->fetch();
$stmt->close();
$avg_rating = $avg_rating ? round($avg_rating, 2) : "No ratings yet";

// Fetch all reviews for this court
$stmt = $conn->prepare("
    SELECT r.rating, r.comment, r.created_at, u.username
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.court_id = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $court_id);
$stmt->execute();
$reviews = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Court Details</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 700px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 18px rgba(0,0,0,0.10); padding: 30px; }
        h1 { color: #007D14; margin-bottom: 10px; }
        .court-info { margin-bottom: 25px; }
        .court-info span { display: inline-block; margin-right: 20px; font-size: 15px; }
        .rating { font-size: 22px; color: #FFD700; }
        .reviews-title { color: #007D14; margin-bottom: 10px; }
        .review { border-bottom: 1px solid #eee; padding: 12px 0; }
        .review:last-child { border-bottom: none; }
        .review .user { font-weight: bold; color: #007D14; }
        .review .stars { color: #FFD700; font-size: 17px; }
        .review .date { color: #888; font-size: 12px; }
        .review .comment { margin: 5px 0 0 0; color: #222; }
        .back-link { display: inline-block; margin-top: 25px; color: #007D14; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?= htmlspecialchars($court_name) ?></h1>
        <div class="court-info">
            <span><b>Status:</b> <?= htmlspecialchars($status) ?></span>
            <span><b>Open:</b> <?= htmlspecialchars(substr($open_time,0,5)) ?> PM</span>
            <span><b>Close:</b> <?= htmlspecialchars(substr($close_time,0,5)) ?> PM</span>
        </div>
        <div>
            <b>Average Rating:</b>
            <span class="rating">
                <?php
                if (is_numeric($avg_rating)) {
                    echo str_repeat('★', floor($avg_rating));
                    if ($avg_rating-floor($avg_rating) >= 0.5) echo '½';
                    echo str_repeat('☆', 5-ceil($avg_rating));
                    echo " ($avg_rating/5)";
                } else {
                    echo "No ratings yet";
                }
                ?>
            </span>
        </div>
        <h2 class="reviews-title">Reviews</h2>
        <?php if ($reviews->num_rows > 0): ?>
            <?php while($row = $reviews->fetch_assoc()): ?>
                <div class="review">
                    <span class="user"><?= htmlspecialchars($row['username']) ?></span>
                    <span class="stars"><?= str_repeat('★', (int)$row['rating']) . str_repeat('☆', 5-(int)$row['rating']) ?></span>
                    <span class="date"><?= htmlspecialchars($row['created_at']) ?></span>
                    <div class="comment"><?= nl2br(htmlspecialchars($row['comment'])) ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="color:#888;">No reviews for this court yet.</div>
        <?php endif; ?>
        <a href="booking.php" class="back-link">&larr; Back to Booking</a>
    </div>
</body>
</html>
<?php $stmt->close(); ?>
