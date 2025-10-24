<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'] ?? null;
    $user_id = $_POST['user_id'] ?? null;
    $amount = $_POST['amount'] ?? null;
    $payment_method = $_POST['payment_method'] ?? null;
    $reference = $_POST['reference'] ?? null;
    $status = $_POST['status'] ?? 'Pending';

    $stmt = $conn->prepare("INSERT INTO payments (booking_id, user_id, amount, payment_method, reference, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iidsss", $booking_id, $user_id, $amount, $payment_method, $reference, $status);

    if ($stmt->execute()) {
        echo "Payment record inserted successfully.";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request.";
}
?>
