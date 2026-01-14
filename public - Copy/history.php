<?php
session_start();

// ✅ Correct include path
require_once __DIR__ . '/../app/config/config.php';
// or if you use db_connect.php
// require_once __DIR__ . '/../app/config/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_id']) && isset($_POST['review_rating'])) {
    $booking_id = intval($_POST['booking_id']);
    $rating = intval($_POST['review_rating']);
    $comment = trim($_POST['review_comment'] ?? '');

    $court_id = null;
    $cq = $conn->prepare("SELECT court_id, user_id FROM bookings WHERE id = ?");
    $cq->bind_param("i", $booking_id);
    $cq->execute();
    $cres = $cq->get_result();
    if ($cres && $crow = $cres->fetch_assoc()) {
        $court_id = intval($crow['court_id']);
        if (intval($crow['user_id']) !== $user_id) {
            $cq->close();
            header("Location: history.php?error=not_allowed");
            exit();
        }
    } else {
        $cq->close();
        header("Location: history.php?error=booking_not_found");
        exit();
    }
    $cq->close();

$check = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND booking_id = ?");
$check->bind_param("ii", $user_id, $booking_id);
$check->execute();
$reviewExists = $check->get_result()->fetch_assoc();
$check->close();

if ($reviewExists) {
    $updRev = $conn->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?");
    $updRev->bind_param("isi", $rating, $comment, $reviewExists['id']);
    $updRev->execute();
    $updRev->close();
} else {
    $ins = $conn->prepare("INSERT INTO reviews (user_id, court_id, booking_id, rating, comment, created_at) 
                           VALUES (?, ?, ?, ?, ?, NOW())");
    $ins->bind_param("iiiis", $user_id, $court_id, $booking_id, $rating, $comment);
    $ins->execute();
    $ins->close();
}

    header("Location: history.php?success=review_submitted");
    exit();
}

$sql = "SELECT b.*, c.court_name 
        FROM bookings b 
        LEFT JOIN courts c ON b.court_id = c.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Booking History - Badminton Court</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
html, body { height: 100%; width: 100%; }
body {
    font-family: Arial, sans-serif;
    background: url('assets/images/1.png') no-repeat center center fixed;
    background-size: cover;
    color: white;
    min-height: 100vh;
}
header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #007D14;
    padding: 25px 15px;
}
.logo { font-size: 24px; font-weight: bold; }
nav ul { list-style: none; display: flex; margin: 0; padding: 0; }
nav ul li { margin: 0 15px; }
nav ul li a { text-decoration: none; color: white; font-weight: bold; }
nav ul li a:hover { color: #white; }
nav ul li a.active { color: #white; }
.header-right { display: flex; align-items: center; }
.logout-btn {
    background: transparent;
    color: white;
    padding: 5px;
    border: 2px solid white;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.3s ease;
}
.logout-btn:hover { background: red; border-color: red; color: white; }
.container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 0 20px;
}
.page-title {
    text-align: center;
    font-size: 36px;
    margin-bottom: 30px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
}
.booking-card {
    background: rgba(255, 255, 255, 0.95);
    color: #333;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    transition: transform 0.3s ease;
}
.booking-card:hover { transform: translateY(-2px); }
.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #007D14;
}
.booking-id { font-size: 18px; font-weight: bold; color: #007D14; }
.status {
    padding: 5px 15px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 14px;
}
.status.pending { background: #fff3cd; color: #856404; }
.status.approved { background: #d4edda; color: #155724; }
.status.rejected { background: #f8d7da; color: #721c24; }
.status.completed { background: #cce5ff; color: #004085; }
.booking-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}
.detail-item { display: flex; flex-direction: column; }
.detail-label {
    font-weight: bold;
    color: #666;
    font-size: 12px;
    text-transform: uppercase;
    margin-bottom: 5px;
}
.detail-value { font-size: 16px; color: #333; }
.booking-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-bottom: 10px;
}
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
}
.btn-primary { background: #007D14; color: white; }
.btn-primary:hover { background: #005f0e; }
.btn-secondary { background: #6c757d; color: white; }
.btn-secondary:hover { background: #545b62; }
.no-bookings {
    text-align: center;
    padding: 50px;
    background: rgba(255, 255, 255, 0.95);
    color: #666;
    border-radius: 12px;
    font-size: 18px;
}
.no-bookings i {
    font-size: 48px;
    margin-bottom: 20px;
    color: #ccc;
}

.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9998;
}
.modal {
    width: 90%;
    max-width: 520px;
    background: #fff;
    color: #222;
    border-radius: 12px;
    padding: 18px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.4);
    transform: translateY(-10px);
    opacity: 0;
    transition: all 180ms ease;
    z-index: 9999;
}
.modal.show { transform: translateY(0); opacity: 1; }
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
}
.modal-title { font-size: 18px; font-weight: 700; }
.modal-body { padding-top: 12px; }
.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px solid #eee;
}

.star-rating {
    display:flex;
    gap: 8px;
    justify-content: center;
    margin-bottom: 12px;
}
.star {
    font-size: 30px;
    color: #ddd;
    cursor: pointer;
    transition: transform 120ms ease, color 120ms ease;
}
.star.hovered, .star.selected {
    color: #ffca08;
    transform: scale(1.07);
}

.modal textarea {
    width: 100%;
    min-height: 90px;
    resize: vertical;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
}

@media (max-width: 560px) {
    .modal { padding: 14px; }
    .star { font-size: 26px; }
}
.existing-review {
    margin-top: 10px;
    font-style: italic;
    color: #555;
}
</style>
</head>
<body>

<header>
    </div>
</header>

<div class="container">
    <h1 class="page-title">Booking History</h1>

    <?php if (empty($bookings)): ?>
        <div class="no-bookings">
            <i class="fas fa-history"></i>
            <p>No booking history found.</p>
            <p>Start by making your first booking!</p>
        </div>
    <?php else: ?>
        <?php foreach ($bookings as $booking): ?>
            <div class="booking-card">
                <div class="booking-header">
                    <div class="booking-id">Booking #<?= htmlspecialchars($booking['id']) ?></div>
                    <div class="status <?= strtolower(htmlspecialchars($booking['status'])) ?>">
                        <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                    </div>
                </div>

                <div class="booking-details">
                    <div class="detail-item">
                        <div class="detail-label">Court</div>
                        <div class="detail-value"><?= htmlspecialchars($booking['court_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Date</div>
                        <div class="detail-value"><?= date('M d, Y', strtotime($booking['date'])) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Time</div>
                        <div class="detail-value"><?= date('g:i A', strtotime($booking['start_time'])) ?> - <?= date('g:i A', strtotime($booking['end_time'])) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Players</div>
                        <div class="detail-value">
                            <?= isset($booking['people']) ? intval($booking['people']) . ' players' : 'N/A'; ?>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Payment Method</div>
                        <div class="detail-value"><?= ucfirst(htmlspecialchars($booking['payment_method'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Total Amount</div>
                        <div class="detail-value">₱<?= number_format($booking['total_payment'] ?? 0, 2) ?></div>
                    </div>
                </div>

                <div class="booking-actions">
                    <?php if ($booking['status'] == 'pending'): ?>
                        <button class="btn btn-secondary"><i class="fas fa-clock"></i> Pending</button>
                    <?php elseif ($booking['status'] == 'approved'): ?>
                        <button class="btn btn-primary"><i class="fas fa-check"></i> Approved</button>
                    <?php elseif ($booking['status'] == 'rejected'): ?>
                        <button class="btn btn-secondary"><i class="fas fa-times"></i> Rejected</button>
                    <?php else: ?>
                        <button class="btn btn-primary"><i class="fas fa-check-circle"></i> Completed</button>
                        <?php if (!isset($booking['review_rating']) || $booking['review_rating'] == '' ): ?>
                            <button class="btn btn-secondary" onclick="openReviewModal(<?= htmlspecialchars($booking['id']) ?>)">📝 Add Review</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($booking['status'] == 'completed'): ?>
                    <div class="review-section">
                        <?php if (isset($booking['review_rating']) && $booking['review_rating'] !== '' && $booking['review_rating'] !== null): ?>
                            <div class="existing-review">
                                <strong>Your Review:</strong><br>
                                <?php
                                $rr = intval($booking['review_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $rr
                                        ? '<i class="fas fa-star" style="color:#ffca08;"></i> '
                                        : '<i class="far fa-star" style="color:#ccc;"></i> ';
                                }
                                ?>
                                <br><em><?= nl2br(htmlspecialchars($booking['review_comment'] ?? '')) ?></em>
                            </div>
                        <?php else: ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div id="modal-backdrop" class="modal-backdrop" onclick="backdropClick(event)">
    <div id="review-modal" class="modal" role="dialog" aria-modal="true" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-title">Rate your experience</div>
            <button onclick="closeReviewModal()" aria-label="Close" style="background:none;border:none;cursor:pointer;font-size:18px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="modal-review-form" action="history.php" method="POST">
                <input type="hidden" id="modal-booking-id" name="booking_id" value="">
                <div class="star-rating" id="star-rating">
                    <i class="fa-star star" data-value="1"></i>
                    <i class="fa-star star" data-value="2"></i>
                    <i class="fa-star star" data-value="3"></i>
                    <i class="fa-star star" data-value="4"></i>
                    <i class="fa-star star" data-value="5"></i>
                </div>

                <input type="hidden" name="review_rating" id="modal-review-rating" value="" required>

                <textarea name="review_comment" id="modal-review-comment" placeholder="Write your review..." required></textarea>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeReviewModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const backdrop = document.getElementById('modal-backdrop');
const modal = document.getElementById('review-modal');
const bookingInput = document.getElementById('modal-booking-id');
const ratingInput = document.getElementById('modal-review-rating');
const commentInput = document.getElementById('modal-review-comment');

(function prepareStars(){
    const starContainer = document.getElementById('star-rating');
    const stars = Array.from(starContainer.querySelectorAll('.star'));
    stars.forEach(st => {
        st.classList.add('fa', 'fa-star'); // fontawesome solid
        st.addEventListener('mouseenter', starMouseEnter);
        st.addEventListener('mouseleave', starMouseLeave);
        st.addEventListener('click', starClick);
    });
})();

function openReviewModal(bookingId) {
    bookingInput.value = bookingId;
    ratingInput.value = "";
    commentInput.value = "";
    clearStarSelection();
    backdrop.style.display = 'flex';
    setTimeout(()=> { modal.classList.add('show'); }, 10);
}

function closeReviewModal() {
    modal.classList.remove('show');
    setTimeout(()=> { backdrop.style.display = 'none'; }, 180);
}

function backdropClick(e) {
    if (e.target === backdrop) closeReviewModal();
}

function starMouseEnter(e) {
    const val = parseInt(e.target.getAttribute('data-value'));
    highlightStars(val);
}
function starMouseLeave(e) {
    const currently = parseInt(ratingInput.value) || 0;
    highlightStars(currently);
}
function starClick(e) {
    const val = parseInt(e.target.getAttribute('data-value'));
    ratingInput.value = val;
    document.getElementById('modal-review-rating').value = val;
    selectStars(val);
}
function highlightStars(val) {
    const stars = document.querySelectorAll('#star-rating .star');
    stars.forEach(st => {
        const v = parseInt(st.getAttribute('data-value'));
        if (v <= val) st.classList.add('hovered');
        else st.classList.remove('hovered');
    });
}
function selectStars(val) {
    const stars = document.querySelectorAll('#star-rating .star');
    stars.forEach(st => {
        const v = parseInt(st.getAttribute('data-value'));
        if (v <= val) {
            st.classList.add('selected');
            st.classList.remove('hovered');
        } else {
            st.classList.remove('selected');
            st.classList.remove('hovered');
        }
    });
}
function clearStarSelection() {
    const stars = document.querySelectorAll('#star-rating .star');
    stars.forEach(st => {
        st.classList.remove('selected', 'hovered');
    });
}

document.getElementById('modal-review-form').addEventListener('submit', function(e){
    const val = document.getElementById('modal-review-rating').value;
    if (!val || parseInt(val) < 1) {
        e.preventDefault();
        alert('Please select a star rating before submitting.');
        return false;
    }
});
</script>
</body>
</html>
