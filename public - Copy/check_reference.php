<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['reference'])) {
    $reference_no = $_GET['reference'];

    // Check if reference number already exists
    $stmt = $conn->prepare("SELECT id FROM payments WHERE reference_no = ?");
    $stmt->bind_param("s", $reference_no);
    $stmt->execute();
    $result = $stmt->get_result();

    echo json_encode([
        'exists' => $result->num_rows > 0
    ]);

    $stmt->close();
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>
