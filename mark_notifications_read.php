<?php
// mark_notification_read.php
session_start();
header('Content-Type: application/json');
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

if (empty($input['id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing id']);
    exit();
}

$notif_id = (int)$input['id'];
$user_id = $_SESSION['user_id'];

try {
    // Prefer is_read column
    $res = $conn->query("SHOW COLUMNS FROM `notifications` LIKE 'is_read'");
    if ($res && $res->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // Optionally return a redirect URL based on the notification — if you have a column like 'link' in DB
    $stmt = $conn->prepare("SELECT link FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    $response = ['success' => true];
    if (!empty($row['link'])) {
        $response['redirect'] = $row['link']; // make sure links are safe if used
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
