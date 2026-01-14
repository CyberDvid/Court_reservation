<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$sql_users = "SELECT first_name, middle_name, last_name, contact_number, username, status, created_at 
              FROM users 
              WHERE user_type != 'admin'
              ORDER BY created_at DESC";
$result_users = $conn->query($sql_users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registered Users</title>
    <style>
        body { font-family: Arial; background-image: url('1.png'); background-size: cover; margin:0; padding:0;}
        .header { background-color: #007D14; color: white; padding: 15px; text-align:center; font-size:22px; font-weight:bold; }
        table { width: 90%; margin: 30px auto; background: rgba(255,255,255,0.95); border-radius:10px; border-collapse: collapse; box-shadow:0 0 10px rgba(0,0,0,0.2);}
        th, td { padding:12px; text-align:center; border:1px solid #ccc;}
        th { background-color:#007D14; color:white;}
        tr:hover { background-color:#f2f2f2;}
    </style>
</head>
<body>

<div class="header">Registered Users</div>

<table>
    <tr>
        <th>Full Name</th>
        <th>Contact Number</th>
        <th>Username</th>
        <th>Status</th>
        <th>Date Registered</th>
    </tr>

    <?php if ($result_users && $result_users->num_rows > 0): ?>
        <?php while ($user = $result_users->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']); ?></td>
                <td><?= htmlspecialchars($user['contact_number']); ?></td>
                <td><?= htmlspecialchars($user['username']); ?></td>
                <td><?= htmlspecialchars($user['status']); ?></td>
                <td><?= htmlspecialchars($user['created_at']); ?></td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="5">No registered users found.</td></tr>
    <?php endif; ?>
</table>

</body>
</html>
