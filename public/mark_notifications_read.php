<?php
// mark_notifications_read.php
session_start();
header('Content-Type: application/json');
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$user_id = (int)$_SESSION['user_id'];
$markAll = isset($input['all']) ? (bool)$input['all'] : false;
$hasId = isset($input['id']) && $input['id'] !== '';
$notif_id = $hasId ? (int)$input['id'] : null;

try {
    // Detect schema: is_read vs status
    $hasIsRead = false;
    $res = $conn->query("SHOW COLUMNS FROM `notifications` LIKE 'is_read'");
    if ($res && $res->num_rows > 0) {
        $hasIsRead = true;
    }

    if ($markAll || !$hasId) {
        // Mark ALL for this user as read
        if ($hasIsRead) {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)");
            $stmt->bind_param("i", $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE user_id = ? AND (status = 'unread' OR status IS NULL)");
            $stmt->bind_param("i", $user_id);
        }
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        echo json_encode(['success' => true, 'updated' => $affected]);
        exit();
    }

    // Else: mark a single notification as read
    if ($hasIsRead) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $user_id);
    }
    $stmt->execute();
    $stmt->close();

    // Optionally return a redirect URL based on the notification — if you have a column like 'link' in DB
    $stmt = $conn->prepare("SELECT link FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    $response = ['success' => true];
    if (!empty($row['link'])) {
        $response['redirect'] = $row['link'];
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
