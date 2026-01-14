<?php
session_start();

// ✅ Correct include paths
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/bootstrap.php';

// Optional: remove duplicate DB connection below (you already have it in config.php)
$host = "localhost";
$dbname = "court_db";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

 $email_verified = false;
 $user_data = null;
 $error_message = '';
 $success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_email'])) {
        // Step 1: Verify email
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error_message = "Please enter your email address!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address!";
        } else {
            $query = "SELECT * FROM users WHERE email = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user_data = $result->fetch_assoc();
                $email_verified = true;
                $_SESSION['verified_email'] = $email;
                $_SESSION['user_id'] = $user_data['id'];
            } else {
                $error_message = "Email not found in our system!";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['reset_password'])) {
        // Step 2: Reset password
        if (!isset($_SESSION['verified_email']) || !isset($_SESSION['user_id'])) {
            $error_message = "Please verify your email first!";
        } else {
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            // Validation
            if (empty($new_password) || empty($confirm_password)) {
                $error_message = "All password fields are required!";
            } elseif ($new_password !== $confirm_password) {
                $error_message = "Passwords do not match!";
            } elseif (strlen($new_password) < 8) {
                $error_message = "Password must be at least 8 characters long!";
            } elseif (!preg_match('/[A-Z]/', $new_password)) {
                $error_message = "Password must contain at least one uppercase letter!";
            } elseif (!preg_match('/[a-z]/', $new_password)) {
                $error_message = "Password must contain at least one lowercase letter!";
            } elseif (!preg_match('/[0-9]/', $new_password)) {
                $error_message = "Password must contain at least one number!";
            } else {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                
                if ($update_stmt->execute()) {
                    $success_message = "Password updated successfully! You can now login with your new password.";
                    // Clear session
                    unset($_SESSION['verified_email']);
                    unset($_SESSION['user_id']);
                } else {
                    $error_message = "Error updating password. Please try again.";
                }
                $update_stmt->close();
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
  <title>Forgot Password - Badminton Court Booking</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      min-height: 100vh;
      background: url('assets/images/1.png') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .forgot-password-container {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(15px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 20px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      width: 100%;
      max-width: 420px;
      overflow: hidden;
      animation: slideUp 0.5s ease-out;
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .header {
      background: rgba(255, 255, 255, 0.05);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      color: white;
      padding: 30px;
      text-align: center;
    }

    .header h1 {
      font-size: 28px;
      font-weight: 600;
      margin-bottom: 10px;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .header p {
      opacity: 0.9;
      font-size: 14px;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    .content {
      padding: 40px;
    }

    .step-indicator {
      display: flex;
      justify-content: center;
      margin-bottom: 30px;
      position: relative;
    }

    .step-indicator::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 25%;
      right: 25%;
      height: 2px;
      background: rgba(255, 255, 255, 0.2);
      z-index: 1;
    }

    .step {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.15);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 16px;
      color: rgba(255, 255, 255, 0.7);
      position: relative;
      z-index: 2;
      transition: all 0.3s ease;
    }

    .step.active {
      background: rgba(255, 255, 255, 0.9);
      color: white;
      transform: scale(1.1);
      box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
    }

    .step.completed {
      background: rgba(40, 167, 69, 0.8);
      color: white;
    }

    .form-section {
      margin-bottom: 30px;
    }

    .form-section h3 {
      color: white;
      font-size: 18px;
      font-weight: 600;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    .form-section h3 i {
      color: rgba(255, 255, 255, 0.9);
    }

    .input-group {
      position: relative;
      margin-bottom: 20px;
    }

    .input-group input {
      width: 100%;
      padding: 15px 15px 15px 50px;
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 10px;
      font-size: 16px;
      transition: all 0.3s ease;
      background: rgba(255, 255, 255, 0.1);
      color: white;
    }

    .input-group input::placeholder {
      color: rgba(255, 255, 255, 0.6);
    }

    .input-group input:focus {
      outline: none;
      border-color: #4dabf7;
      background: rgba(255, 255, 255, 0.2);
      box-shadow: 0 0 0 3px rgba(77, 171, 247, 0.3);
    }

    .input-group i {
      position: absolute;
      left: 18px;
      top: 50%;
      transform: translateY(-50%);
      color: rgba(255, 255, 255, 0.7);
      font-size: 18px;
      transition: color 0.3s ease;
    }

    .input-group input:focus + i {
      color: #4dabf7;
    }

    .input-group.error input {
      border-color: #ff6b6b;
    }

    .input-group.error i {
      color: #ff6b6b;
    }

    .password-requirements {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 8px;
      padding: 15px;
      margin-top: 10px;
    }

    .password-requirements h4 {
      color: white;
      font-size: 14px;
      margin-bottom: 10px;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    .password-requirements ul {
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .password-requirements li {
      color: rgba(255, 255, 255, 0.8);
      font-size: 13px;
      margin-bottom: 5px;
      padding-left: 20px;
      position: relative;
    }

    .password-requirements li:before {
      content: "✓";
      position: absolute;
      left: 0;
      color: #28a745;
    }

    .strength-indicator {
      height: 6px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 3px;
      margin-top: 8px;
      overflow: hidden;
    }

    .strength-bar {
      height: 100%;
      border-radius: 3px;
      transition: all 0.3s ease;
      width: 0%;
    }

    .strength-weak { 
      background: linear-gradient(90deg, #ff6b6b, #fd7e14); 
      width: 33%; 
    }
    
    .strength-medium { 
      background: linear-gradient(90deg, #fd7e14, #ffc107); 
      width: 66%; 
    }
    
    .strength-strong { 
      background: linear-gradient(90deg, #28a745, #20c997); 
      width: 100%; 
    }

    .strength-text {
      font-size: 12px;
      margin-top: 5px;
      font-weight: 500;
      color: rgba(255, 255, 255, 0.8);
    }

    .btn {
      width: 100%;
      padding: 15px;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      position: relative;
      overflow: hidden;
    }

    .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s ease;
    }

    .btn:hover::before {
      left: 100%;
    }

    .btn-primary {
      background: linear-gradient(135deg, #4dabf7, #339af0);
      color: white;
      box-shadow: 0 4px 15px rgba(77, 171, 247, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(77, 171, 247, 0.4);
      background: linear-gradient(135deg, #339af0, #4dabf7);
    }

    .btn-secondary {
      background: linear-gradient(135deg, #6c757d, #5a6268);
      color: white;
      box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
    }

    .btn-secondary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
    }

    .alert {
      padding: 15px 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .alert-error {
      background: rgba(255, 0, 0, 0.15);
      border: 1px solid rgba(255, 0, 0, 0.3);
      color: white;
    }

    .alert-success {
      background: rgba(0, 255, 0, 0.15);
      border: 1px solid rgba(0, 255, 0, 0.3);
      color: white;
    }

    .back-link {
      text-align: center;
      margin-top: 20px;
    }

    .back-link a {
      color: #4dabf7;
      text-decoration: none;
      font-weight: 500;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s ease;
    }

    .back-link a:hover {
      color: #339af0;
      text-decoration: underline;
    }

    .user-info {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 20px;
      text-align: center;
    }

    .user-info .user-avatar {
      width: 60px;
      height: 60px;
      background: linear-gradient(135deg, #4dabf7, #339af0);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 15px;
      font-size: 24px;
      color: white;
      box-shadow: 0 4px 15px rgba(77, 171, 247, 0.3);
    }

    .user-info .user-email {
      color: white;
      font-size: 14px;
      font-weight: 500;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    @media (max-width: 600px) {
      .forgot-password-container {
        margin: 20px;
        border-radius: 15px;
      }
      
      .header {
        padding: 25px 20px;
      }
      
      .header h1 {
        font-size: 24px;
      }
      
      .content {
        padding: 30px 20px;
      }
      
      .step {
        width: 35px;
        height: 35px;
        font-size: 14px;
      }
    }
  </style>
</head>
<body>

  <div class="forgot-password-container">
    <div class="header">
      <h1><i class="fas fa-key"></i> Forgot Password</h1>
      <p>Reset your password in two simple steps</p>
    </div>
    
    <div class="content">
      <div class="step-indicator">
        <div class="step <?php echo !$email_verified ? 'active' : 'completed'; ?>">1</div>
        <div class="step <?php echo $email_verified ? 'active' : ''; ?>">2</div>
      </div>

      <?php if (!empty($error_message)): ?>
          <div class="alert alert-error">
              <i class="fas fa-exclamation-circle"></i>
              <span><?php echo $error_message; ?></span>
          </div>
      <?php endif; ?>

      <?php if (!empty($success_message)): ?>
          <div class="alert alert-success">
              <i class="fas fa-check-circle"></i>
              <span><?php echo $success_message; ?></span>
          </div>
      <?php endif; ?>

      <?php if (!$email_verified): ?>
        <!-- Step 1: Email Verification -->
        <div class="form-section">
          <h3><i class="fas fa-envelope"></i> Verify Your Email</h3>
          
          <form method="POST" action="forgot_password.php">
            <div class="input-group">
              <i class="fas fa-envelope"></i>
              <input type="email" name="email" placeholder="Enter your email address" required
                     value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <button type="submit" name="verify_email" class="btn btn-primary">
              <i class="fas fa-search"></i> Verify Email
            </button>
          </form>
        </div>
      <?php else: ?>
        <!-- Step 2: Reset Password -->
        <div class="user-info">
          <div class="user-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="user-email"><?php echo htmlspecialchars($_SESSION['verified_email']); ?></div>
        </div>

        <div class="form-section">
          <h3><i class="fas fa-lock"></i> Set New Password</h3>
          
          <form method="POST" action="forgot_password.php">
            <div class="input-group">
              <i class="fas fa-lock"></i>
              <input type="password" id="newPassword" name="new_password" placeholder="New Password" required>
              <div class="strength-indicator">
                <div class="strength-bar" id="strengthBar"></div>
              </div>
              <div class="strength-text" id="strengthText"></div>
            </div>

            <div class="password-requirements">
              <h4>Password Requirements:</h4>
              <ul>
                <li>At least 8 characters</li>
                <li>At least one uppercase letter</li>
                <li>At least one lowercase letter</li>
                <li>At least one number</li>
              </ul>
            </div>

            <div class="input-group">
              <i class="fas fa-lock"></i>
              <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm New Password" required>
            </div>

            <button type="submit" name="reset_password" class="btn btn-primary">
              <i class="fas fa-save"></i> Update Password
            </button>
          </form>
        </div>
      <?php endif; ?>

      <div class="back-link">
        <a href="index.php">
          <i class="fas fa-arrow-left"></i> Back to Login
        </a>
      </div>
    </div>
  </div>

  <script>
    // Password strength checker
    const newPasswordInput = document.getElementById('newPassword');
    if (newPasswordInput) {
      newPasswordInput.addEventListener('input', function() {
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
    }

    // Real-time password confirmation validation
    const confirmPasswordInput = document.getElementById('confirmPassword');
    if (confirmPasswordInput) {
      confirmPasswordInput.addEventListener('input', function() {
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && newPassword !== confirmPassword) {
          this.parentElement.classList.add('error');
        } else {
          this.parentElement.classList.remove('error');
        }
      });
    }
  </script>

</body>
</html>