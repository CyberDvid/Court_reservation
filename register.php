<?php
session_start();

$host = "localhost";
$dbname = "court_db";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = $conn->real_escape_string($_POST['first-name']);
    $middle_name = $conn->real_escape_string($_POST['middle-name']);
    $last_name = $conn->real_escape_string($_POST['last-name']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);
    $user_name = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];

    if ($password !== $confirm_password) {
        echo "<script>
                alert('Passwords do not match!');
                window.location.href = 'register.php';
              </script>";
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $check_stmt = $conn->prepare("SELECT username FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $user_name);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "<script>
                alert('Username already exists! Please choose a different one.');
                window.location.href = 'register.php';
              </script>";
        exit();
    }
    $check_stmt->close();

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (first_name, middle_name, last_name, contact_number, username, password) VALUES (?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("SQL error: " . $conn->error);
    }

    $stmt->bind_param("ssssss", $first_name, $middle_name, $last_name, $contact_number, $user_name, $hashed_password);

    if ($stmt->execute()) {
        echo "<script>
                alert('Account created successfully!');
                window.location.href = 'index.php'; 
              </script>";
        exit();
    } else {
        echo "<script>
                alert('Error: " . addslashes($stmt->error) . "');
                window.location.href = 'register.php';
              </script>";
        exit();
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Glass Register Page</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    html, body {
      height: 100vh;
      overflow: hidden;
    }

    body {
      display: flex;
      justify-content: center;
      align-items: center;
      background: url('1.png') no-repeat center center/cover;
      background-attachment: fixed;
    }

    .container {
        width: 380px;
        padding: 40px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
        color: #fff;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .container h2 {
      text-align: center;
      margin-bottom: 30px;
      font-size: 26px;
    }

    .input-box {
      position: relative;
      margin-bottom: 20px;
    }

    .input-box i {
      position: absolute;
      top: 50%;
      left: 15px;
      transform: translateY(-50%);
      color: #ddd;
      font-size: 16px;
    }

    .input-box input {
      width: 100%;
      padding: 12px 12px 12px 40px;
      border: none;
      border-bottom: 1px solid #ddd;
      outline: none;
      background: transparent;
      color: #fff;
      font-size: 15px;
    }

    .input-box input::placeholder {
      color: #ccc;
    }

    button {
      width: 100%;
      padding: 14px;
      border: none;
      border-radius: 10px;
      background: #fff;
      color: #000;
      font-weight: bold;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s;
      margin: 25px 0;
    }

    button:hover {
      background: #ddd;
    }

    p {
      text-align: center;
      font-size: 14px;
    }

    p a {
      color: #fff;
      font-weight: bold;
      text-decoration: none;
    }

    .options {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 15px 0;
    }

    .options input[type="checkbox"] {
      accent-color: #fff;
    }

    .options label {
      color: #fff;
      font-size: 13px;
      cursor: pointer;
    }
  </style>
</head>
<body>

  <div class="container">
    <h2>Register</h2>

    <form action="register.php" method="POST" autocomplete="off">

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="first-name" placeholder="First Name" required>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="middle-name" placeholder="Middle Name">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="last-name" placeholder="Last Name" required>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-phone"></i>
        <input type="text" name="contact_number" placeholder="Contact #" required>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-id-badge"></i>
        <input type="text" name="username" placeholder="Username" required>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-lock"></i>
        <input type="password" id="passwordField" name="password" placeholder="Password" required>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-lock"></i>
        <input type="password" id="confirmPasswordField" name="confirm-password" placeholder="Confirm Password" required>
      </div>

      <div class="options">
        <input type="checkbox" id="showPassword" onclick="togglePasswordVisibility()">
        <label for="showPassword">Show Password</label>
      </div>

      <button type="submit">Register</button>

      <p>Already have an account? <a href="index.php">Login here</a></p>
    </form>
  </div>

  <script>
    function togglePasswordVisibility() {
        const showPassword = document.getElementById('showPassword');
        const passwordField = document.getElementById('passwordField');
        const confirmPasswordField = document.getElementById('confirmPasswordField');

        if (showPassword.checked) {
            passwordField.type = 'text';
            confirmPasswordField.type = 'text';
        } else {
            passwordField.type = 'password';
            confirmPasswordField.type = 'password';
        }
    }
  </script>

</body>
</html>