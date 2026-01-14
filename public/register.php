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

 $error_message = '';
 $success_message = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = $conn->real_escape_string(trim($_POST['first-name']));
    $middle_name = $conn->real_escape_string(trim($_POST['middle-name']));
    $last_name = $conn->real_escape_string(trim($_POST['last-name']));
    $contact_number = $conn->real_escape_string(trim($_POST['contact_number']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $user_name = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];
    $terms = isset($_POST['terms']) ? 1 : 0;

    // Validation checks
    if (empty($first_name) || empty($last_name) || empty($contact_number) || empty($email) || empty($user_name) || empty($password)) {
        $error_message = "All required fields must be filled!";
    }
    elseif (strlen($first_name) < 2 || strlen($last_name) < 2) {
        $error_message = "First and last names must be at least 2 characters long!";
    }
    elseif (!preg_match('/^[a-zA-Z\s]+$/', $first_name) || !preg_match('/^[a-zA-Z\s]+$/', $last_name)) {
        $error_message = "Names can only contain letters and spaces!";
    }
    elseif (!preg_match('/^[0-9]{10,15}$/', $contact_number)) {
        $error_message = "Please enter a valid phone number (10-15 digits)!";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address!";
    }
    elseif (strlen($user_name) < 4) {
        $error_message = "Username must be at least 4 characters long!";
    }
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $user_name)) {
        $error_message = "Username can only contain letters, numbers, and underscores!";
    }
    elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    }
    elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long!";
    }
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error_message = "Password must contain at least one uppercase letter!";
    }
    elseif (!preg_match('/[a-z]/', $password)) {
        $error_message = "Password must contain at least one lowercase letter!";
    }
    elseif (!preg_match('/[0-9]/', $password)) {
        $error_message = "Password must contain at least one number!";
    }
    elseif (!$terms) {
        $error_message = "You must agree to the Terms and Conditions!";
    }
    else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT username FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $user_name);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            $error_message = "Username already exists! Please choose a different one.";
        }
        $check_stmt->close();

        // Check if email already exists
        if (empty($error_message)) {
            $email_check_stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
            $email_check_stmt->bind_param("s", $email);
            $email_check_stmt->execute();
            $email_check_stmt->store_result();

            if ($email_check_stmt->num_rows > 0) {
                $error_message = "Email already exists! Please use a different email.";
            }
            $email_check_stmt->close();
        }

        // If no errors, proceed with registration
        if (empty($error_message)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert new user (CLEAN VERSION - NO full_name)
            $stmt = $conn->prepare("INSERT INTO users (first_name, middle_name, last_name, contact_number, email, username, password, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");

            if (!$stmt) {
                $error_message = "Database error: " . $conn->error;
            } else {
                $stmt->bind_param("sssssss", $first_name, $middle_name, $last_name, $contact_number, $email, $user_name, $hashed_password);

                if ($stmt->execute()) {
                    $success_message = "Account created successfully! You can now login.";
                    // Clear form data
                    $_POST = array();
                } else {
                    $error_message = "Error creating account: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

 $conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Badminton Court Booking</title>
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
      overflow-x: hidden;
    }

    body {
      display: flex;
      justify-content: center;
      align-items: center;
      background: url('assets/images/1.png') no-repeat center center/cover;
      background-attachment: fixed;
      min-height: 100vh;
    }

    .container {
        width: 420px;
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
        max-height: 90vh;
        overflow-y: auto;
    }

    .container h2 {
      text-align: center;
      margin-bottom: 25px;
      font-size: 28px;
      font-weight: 600;
    }

    .error-message {
        background: rgba(255, 0, 0, 0.2);
        border: 1px solid rgba(255, 0, 0, 0.5);
        color: #fff;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        animation: shake 0.5s;
    }

    .success-message {
        background: rgba(0, 255, 0, 0.2);
        border: 1px solid rgba(0, 255, 0, 0.5);
        color: #fff;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        animation: slideIn 0.5s;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }

    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .input-box {
      position: relative;
      margin-bottom: 18px;
    }

    .input-box i {
      position: absolute;
      top: 50%;
      left: 15px;
      transform: translateY(-50%);
      color: #ddd;
      font-size: 16px;
      transition: color 0.3s;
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
      transition: border-color 0.3s;
    }

    .input-box input:focus {
      border-bottom-color: #4dabf7;
    }

    .input-box input:focus + i {
      color: #4dabf7;
    }

    .input-box input::placeholder {
      color: #ccc;
    }

    .input-box.error input {
      border-bottom-color: #ff6b6b;
    }

    .input-box.error i {
      color: #ff6b6b;
    }

    .password-requirements {
      font-size: 12px;
      margin-bottom: 15px;
      opacity: 0.8;
      background: rgba(255, 255, 255, 0.1);
      padding: 10px;
      border-radius: 8px;
    }

    .password-requirements p {
      margin-bottom: 5px;
      font-weight: 500;
    }

    .password-requirements ul {
      margin-left: 20px;
      margin-top: 5px;
    }

    .password-requirements li {
      margin-bottom: 3px;
      list-style-type: none;
      position: relative;
      padding-left: 15px;
    }

    .password-requirements li:before {
      content: "•";
      position: absolute;
      left: 0;
    }

    button {
      width: 100%;
      padding: 14px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, #4dabf7, #339af0);
      color: #fff;
      font-weight: bold;
      font-size: 16px;
      cursor: pointer;
      transition: all 0.3s;
      margin: 20px 0;
      position: relative;
      overflow: hidden;
    }

    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(77, 171, 247, 0.4);
    }

    button:active {
      transform: translateY(0);
    }

    p {
      text-align: center;
      font-size: 14px;
      margin-top: 10px;
    }

    p a {
      color: #4dabf7;
      font-weight: bold;
      text-decoration: none;
      transition: color 0.3s;
    }

    p a:hover {
      color: #339af0;
      text-decoration: underline;
    }

    .options {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 15px 0;
    }

    .options input[type="checkbox"] {
      accent-color: #4dabf7;
      width: 18px;
      height: 18px;
      cursor: pointer;
    }

    .options label {
      color: #fff;
      font-size: 13px;
      cursor: pointer;
      user-select: none;
    }

    .options label a {
      color: #4dabf7;
      text-decoration: none;
    }

    .options label a:hover {
      text-decoration: underline;
    }

    .strength-indicator {
      height: 4px;
      background: #ddd;
      border-radius: 2px;
      margin-top: 5px;
      overflow: hidden;
    }

    .strength-bar {
      height: 100%;
      border-radius: 2px;
      transition: all 0.3s;
      width: 0%;
    }

    .strength-weak { background: #ff6b6b; width: 33%; }
    .strength-medium { background: #ffd43b; width: 66%; }
    .strength-strong { background: #51cf66; width: 100%; }

    .strength-text {
      font-size: 11px;
      margin-top: 3px;
      opacity: 0.8;
    }

    /* Scrollbar styling */
    .container::-webkit-scrollbar {
      width: 6px;
    }

    .container::-webkit-scrollbar-track {
      background: rgba(255, 255, 255, 0.1);
      border-radius: 3px;
    }

    .container::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, 0.3);
      border-radius: 3px;
    }

    .container::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, 0.5);
    }

    @media (max-width: 480px) {
      .container {
        width: 95%;
        padding: 30px 20px;
      }
      
      .container h2 {
        font-size: 24px;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <h2><i class="fas fa-user-plus"></i> Register</h2>

    <?php if (!empty($error_message)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST" autocomplete="off" id="registerForm">

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="first-name" placeholder="First Name" required 
               value="<?php echo isset($_POST['first-name']) ? htmlspecialchars($_POST['first-name']) : ''; ?>">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="middle-name" placeholder="Middle Name (Optional)"
               value="<?php echo isset($_POST['middle-name']) ? htmlspecialchars($_POST['middle-name']) : ''; ?>">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="last-name" placeholder="Last Name" required
               value="<?php echo isset($_POST['last-name']) ? htmlspecialchars($_POST['last-name']) : ''; ?>">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-phone"></i>
        <input type="tel" name="contact_number" placeholder="Contact Number" required
               value="<?php echo isset($_POST['contact_number']) ? htmlspecialchars($_POST['contact_number']) : ''; ?>"
               maxlength="15">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-envelope"></i>
        <input type="email" name="email" placeholder="Email Address" required
               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-id-badge"></i>
        <input type="text" name="username" placeholder="Username" required
               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
               minlength="4" maxlength="20">
      </div>

      <div class="input-box">
        <i class="fa-solid fa-lock"></i>
        <input type="password" id="passwordField" name="password" placeholder="Password" required>
        <div class="strength-indicator">
            <div class="strength-bar" id="strengthBar"></div>
        </div>
        <div class="strength-text" id="strengthText"></div>
      </div>

      <!-- PASSWORD REQUIREMENTS RIGHT HERE - DIRECTLY UNDER PASSWORD INPUT -->
      <div class="password-requirements">
        <p>Password Requirements:</p>
        <ul>
          <li>At least 8 characters</li>
          <li>At least one uppercase letter</li>
          <li>At least one lowercase letter</li>
          <li>At least one number</li>
        </ul>
      </div>

      <div class="input-box">
        <i class="fa-solid fa-lock"></i>
        <input type="password" id="confirmPasswordField" name="confirm-password" placeholder="Confirm Password" required>
      </div>

      <div class="options">
        <input type="checkbox" id="showPassword" onclick="togglePasswordVisibility()">
        <label for="showPassword">Show Password</label>
      </div>

      <div class="options">
        <input type="checkbox" id="terms" name="terms" required>
        <label for="terms">I agree to the <a href="#" onclick="showTerms(); return false;">Terms and Conditions</a></label>
      </div>

      <button type="submit">
        <i class="fas fa-user-plus"></i> Create Account
      </button>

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

    // Password strength checker
    document.getElementById('passwordField').addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        
        strengthBar.className = 'strength-bar';
        
        if (password.length === 0) {
            strengthBar.style.width = '0%';
            strengthText.textContent = '';
        } else if (strength <= 2) {
            strengthBar.classList.add('strength-weak');
            strengthText.textContent = 'Weak password';
            strengthText.style.color = '#ff6b6b';
        } else if (strength <= 3) {
            strengthBar.classList.add('strength-medium');
            strengthText.textContent = 'Medium strength';
            strengthText.style.color = '#ffd43b';
        } else {
            strengthBar.classList.add('strength-strong');
            strengthText.textContent = 'Strong password';
            strengthText.style.color = '#51cf66';
        }
    });

    // Real-time validation
    document.getElementById('confirmPasswordField').addEventListener('input', function() {
        const password = document.getElementById('passwordField').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && password !== confirmPassword) {
            this.parentElement.classList.add('error');
        } else {
            this.parentElement.classList.remove('error');
        }
    });

    // Email validation
    document.querySelector('input[name="email"]').addEventListener('blur', function() {
        const email = this.value;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (email && !emailRegex.test(email)) {
            this.parentElement.classList.add('error');
        } else {
            this.parentElement.classList.remove('error');
        }
    });

    // Phone number validation
    document.querySelector('input[name="contact_number"]').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        
        if (this.value.length < 10 || this.value.length > 15) {
            this.parentElement.classList.add('error');
        } else {
            this.parentElement.classList.remove('error');
        }
    });

    function showTerms() {
        const termsText = `
Badminton Court Booking Terms and Conditions

1. Account Registration
- You must provide accurate and complete information
- You are responsible for maintaining the confidentiality of your account
- You must be at least 18 years old to register

2. Court Usage
- Bookings are subject to availability
- Please arrive 10 minutes before your scheduled time
- Cancellations must be made at least 2 hours in advance

3. Payment
- All payments must be made before court usage
- Refunds are provided according to our cancellation policy

4. Conduct
- Users must follow all court rules and regulations
- Inappropriate behavior may result in account suspension

5. Liability
- Users use the facilities at their own risk
- Management is not responsible for lost or stolen items

By registering, you agree to abide by these terms and conditions.
        `;
        
        alert(termsText);
    }

    // Form submission validation
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const password = document.getElementById('passwordField').value;
        const confirmPassword = document.getElementById('confirmPasswordField').value;
        const terms = document.getElementById('terms').checked;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }
        
        if (!terms) {
            e.preventDefault();
            alert('You must agree to the Terms and Conditions!');
            return false;
        }
    });
  </script>

</body>
</html>