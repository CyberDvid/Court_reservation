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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_name = $conn->real_escape_string($_POST['username']);
    $input_password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($input_password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['user_type'];  // Save user_type to session
            
            // Set success message and redirect to same page to show modal
            $_SESSION['success'] = "Login successful! Redirecting...";
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['error'] = "Incorrect password!";
            header("Location: index.php");
            exit();
        }
    } else {
        $_SESSION['error'] = "Username not found!";
        header("Location: index.php");
        exit();
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Glass Login Page</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    /* Reset and base */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    html, body {
      height: 100vh;
      overflow: hidden;
      background: url('1.png') no-repeat center center/cover fixed;
    }

    body {
      display: flex;
      justify-content: center;
      align-items: center;
    }

    /* Container */
    .container {
      width: 350px;
      height: 400px;
      padding: 30px;  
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
      margin-bottom: 25px;
      font-size: 24px;
    }

    /* Inputs */
    .input-box {
      position: relative;
      margin-bottom: 25px;
    }

    .input-box i {
      position: absolute;
      top: 50%;
      left: 0;
      transform: translateY(-50%);
      color: #ddd;
      font-size: 16px;
    }

    .input-box input {
      width: 100%;
      padding: 10px 10px 10px 30px; 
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

    /* Options */
    .options {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 13px;
      margin-bottom: 20px;
    }

    .options label {
      display: flex;
      align-items: center;
      gap: 5px;
      color: #fff;
    }

    .options input[type="checkbox"] {
      accent-color: #fff;
    }

    .options a {
      color: #fff;
      text-decoration: none;
    }

    /* Button */
    button {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: #fff;
      color: #000;
      font-weight: bold;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s;
    }

    button:hover {
      background: #ddd;
    }

    p {
      text-align: center;
      margin-top: 15px;
      font-size: 14px;
    }

    p a {
      color: #fff;
      font-weight: bold;
      text-decoration: none;
    }

    /* MODALS */
    .modal {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      border-radius: 5px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.7);
      width: 270px;
      font-weight: 600;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s ease;
      z-index: 1000;
      color: #fff;
      user-select: none;
    }

    .modal.show {
      opacity: 1;
      pointer-events: auto;
    }

    .error-modal {
      background-color: #222;
      border-left: 5px solid orange;
    }

    .success-modal {
      background-color: #222;
      border-left: 5px solid #4CAF50; /* green */
    }

    .modal span {
      display: block;
      margin-bottom: 5px;
      font-size: 15px;
    }

    .close-btn {
      position: absolute;
      top: 5px;
      right: 8px;
      background: transparent;
      border: none;
      color: #fff;
      font-size: 20px;
      cursor: pointer;
      font-weight: bold;
      line-height: 1;
      padding: 0;
    }

    /* Progress bar at bottom */
    .progress-bar {
      position: absolute;
      bottom: 0;
      left: 0;
      height: 4px;
      width: 100%;
      border-radius: 0 0 5px 5px;
      animation: progressAnimation 1s linear forwards;
    }

    .error-modal .progress-bar {
      background: orange;
    }

    .success-modal .progress-bar {
      background: #4CAF50;
    }

    @keyframes progressAnimation {
      from { width: 100%; }
      to { width: 0; }
    }

  </style>
  <script>
    // Toggle password visibility
    function togglePasswordVisibility() {
      const passwordField = document.getElementById('passwordField');
      const showPasswordCheckbox = document.getElementById('showPassword');

      passwordField.type = showPasswordCheckbox.checked ? 'text' : 'password';
    }

    // Show modal - type: 'error' or 'success', message: string
    function showModal(type, message) {
      const errorModal = document.getElementById('errorModal');
      const successModal = document.getElementById('successModal');

      if (type === 'error') {
        const errorMessage = document.getElementById('errorMessage');
        errorMessage.textContent = message;
        errorModal.classList.add('show');
        resetAnimation(errorModal);
        setTimeout(() => {
          closeModal('errorModal');
        }, 2000);
      } else if (type === 'success') {
        const successMessage = document.getElementById('successMessage');
        successMessage.textContent = message;
        successModal.classList.add('show');
        resetAnimation(successModal);
        setTimeout(() => {
          closeModal('successModal');
          // Redirect to dashboard (admin or normal)
          <?php
            $redirect = 'dashboard.php';
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
                $redirect = 'admin_dashboard.php';
            }
          ?>
          window.location.href = '<?php echo $redirect; ?>';
        }, 1000);
      }
    }

    function resetAnimation(modal) {
      const progressBar = modal.querySelector('.progress-bar');
      progressBar.style.animation = 'none';
      progressBar.offsetHeight; // trigger reflow
      progressBar.style.animation = null;
    }

    function closeModal(id) {
      document.getElementById(id).classList.remove('show');
    }
  </script>
</head>
<body>

  <div class="container">
    <h2>Login</h2>

    <form action="index.php" method="POST" id="loginForm" autocomplete="off" formnovalidate>
      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="username" placeholder="Username" required>
      </div>
      <div class="input-box">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password" id="passwordField" placeholder="Password" required>
      </div>

      <div class="options">
        <label>
          <input type="checkbox" id="showPassword" onclick="togglePasswordVisibility()">
          Show Password
        </label>
        <a href="modules/authentication/forgot_password.php">Forgot Password?</a>
      </div>

      <button type="submit">Login</button>

      <p>Don’t have an account? <a href="modules/authentication/register.php">Register</a></p>
    </form>
  </div>

  <!-- Error Modal -->
  <div id="errorModal" class="modal error-modal" aria-live="assertive" aria-atomic="true" role="alert">
    <span id="errorMessage"></span>
    <button onclick="closeModal('errorModal')" class="close-btn" aria-label="Close">&times;</button>
    <div class="progress-bar"></div>
  </div>

  <!-- Success Modal -->
  <div id="successModal" class="modal success-modal" aria-live="assertive" aria-atomic="true" role="alert">
    <span id="successMessage"></span>
    <button onclick="closeModal('successModal')" class="close-btn" aria-label="Close">&times;</button>
    <div class="progress-bar"></div>
  </div>

  <?php
  // Show modal based on session messages
  if (isset($_SESSION['error'])) {
      $error = htmlspecialchars($_SESSION['error'], ENT_QUOTES);
      echo "<script>document.addEventListener('DOMContentLoaded', function() { showModal('error', `$error`); });</script>";
      unset($_SESSION['error']);
  } elseif (isset($_SESSION['success'])) {
      $success = htmlspecialchars($_SESSION['success'], ENT_QUOTES);
      echo "<script>document.addEventListener('DOMContentLoaded', function() { showModal('success', `$success`); });</script>";
      unset($_SESSION['success']);
  }
  ?>

</body>
</html>
