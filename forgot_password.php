<?php
session_start();
include 'config.php';

$host = "localhost";
$dbname = "court_db";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // store token in password_resets table
        $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires DATETIME NOT NULL
        )");

        $stmt2 = $conn->prepare("INSERT INTO password_resets (email, token, expires) VALUES (?, ?, ?)");
        $stmt2->bind_param("sss", $email, $token, $expires);
        $stmt2->execute();

        // reset link
        $reset_link = "http://localhost/reset_password.php?token=$token";

        // In production, send via mail() or PHPMailer.
        // For testing, we’ll show it directly:
        $_SESSION['success'] = "Password reset link: $reset_link";
    } else {
        $_SESSION['error'] = "Email not found!";
    }

    header("Location: forgot_password.php");
    exit;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password</title>
  <style>
    body {
      background: url('1.png') no-repeat center center/cover;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      font-family: 'Poppins', sans-serif;
      color: #fff;
    }
    .container {
      background: rgba(255, 255, 255, 0.1);
      padding: 30px;
      border-radius: 10px;
      backdrop-filter: blur(10px);
      text-align: center;
      width: 350px;
    }
    input {
      width: 100%;
      padding: 10px;
      margin-top: 15px;
      border: none;
      border-bottom: 1px solid #ccc;
      background: transparent;
      color: #fff;
      outline: none;
    }
    button {
      margin-top: 20px;
      padding: 10px;
      width: 100%;
      border: none;
      border-radius: 5px;
      background: #fff;
      color: #000;
      font-weight: bold;
      cursor: pointer;
    }
    a {
      color: #fff;
      text-decoration: none;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Forgot Password</h2>
    <p>Enter your email to receive a password reset link.</p>

    <form method="POST" action="forgot_password.php">
      <input type="email" name="email" placeholder="Enter your email" required>
      <button type="submit">Send Reset Link</button>
    </form>

    <p style="margin-top: 15px;"><a href="index.php">Back to Login</a></p>

    <?php
    if (isset($_SESSION['error'])) {
        echo "<p style='color: orange; margin-top:15px;'>" . $_SESSION['error'] . "</p>";
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['success'])) {
        echo "<p style='color: lightgreen; margin-top:15px; word-break: break-all;'>" . $_SESSION['success'] . "</p>";
        unset($_SESSION['success']);
    }
    ?>
  </div>
</body>
</html>
