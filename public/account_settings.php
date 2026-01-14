<?php
session_start();

require_once __DIR__ . '/../app/config/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

 $user_id = $_SESSION['user_id'];
 $username = $_SESSION['username'];

// Initialize variables
 $success_message = '';
 $error_message = '';

// Fetch user data - specify only the columns that exist in your table
 $sql = "SELECT id, username, email, contact_number, password FROM users WHERE id = ?";
 $stmt = $conn->prepare($sql);
 $stmt->bind_param("i", $user_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $user = $result->fetch_assoc();
 $stmt->close();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Update personal information
    if (isset($_POST['update_profile'])) {
        $email = $_POST['email'];
        $contact_number = $_POST['contact_number'];
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address";
        } else {
            $update_sql = "UPDATE users SET email = ?, contact_number = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssi", $email, $contact_number, $user_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Profile updated successfully!";
                // Refresh user data
                $sql = "SELECT id, username, email, contact_number, password FROM users WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
            } else {
                $error_message = "Error updating profile: " . $conn->error;
            }
            $update_stmt->close();
        }
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            // Check if new passwords match
            if ($new_password === $confirm_password) {
                // Validate password strength
                if (strlen($new_password) < 8) {
                    $error_message = "Password must be at least 8 characters long";
                } else {
                    // Hash new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    // Update password
                    $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("si", $hashed_password, $user_id);
                    
                    if ($update_stmt->execute()) {
                        $success_message = "Password changed successfully!";
                    } else {
                        $error_message = "Error changing password: " . $conn->error;
                    }
                    $update_stmt->close();
                }
            } else {
                $error_message = "New passwords do not match";
            }
        } else {
            $error_message = "Current password is incorrect";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Account Settings - Badminton Court Booking</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { height: 100%; width: 100%; }
    body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: url('assets/images/1.png') no-repeat center center fixed;
    background-size: cover;
    color: white;
    background-color: rgba(0, 0, 0, 0.3); /* Add a semi-transparent overlay */
}
    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #007D14;
        padding: 10px 20px;
        position: relative;
        z-index: 1100;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .logo { font-size: 24px; font-weight: bold; }
    nav ul { list-style: none; display: flex; margin: 0; padding: 0; align-items: center; }
    nav ul li { margin: 0 15px; }
    nav ul li a {
        text-decoration: none;
        color: white;
        font-weight: bold;
        font-size: 16px;
        transition: color 0.3s ease;
    }
    nav ul li a:hover {
        color: #e0e0e0;
    }

    .header-right {
        display: flex;
        align-items: center;
        position: relative;
    }

    .user-profile {
        display: flex;
        align-items: center;
        background-color: white;
        border-radius: 20px;
        padding: 6px 12px;
        margin-left: 15px;
        cursor: pointer;
        position: relative;
        transition: background 0.3s ease;
        gap: 8px;
    }

    .user-profile:hover {
        background-color: #e6f4ea;
    }

    .user-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #007D14;
        color: white;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 16px;
    }

    .user-name {
        font-size: 14px;
        font-weight: 600;
        color: #333;
        white-space: nowrap;
    }

    .dropdown-icon {
        font-size: 12px;
        color: #666;
        transition: transform 0.3s ease;
    }

    .user-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 120%;
        background: white;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        z-index: 999;
        min-width: 180px;
        overflow: hidden;
        animation: fadeIn 0.2s ease-out;
    }

    .user-dropdown a {
        display: block;
        padding: 12px 15px;
        text-decoration: none;
        color: #333;
        font-size: 14px;
        transition: background 0.25s ease, padding-left 0.25s ease;
    }

    .user-dropdown a:hover {
        background: #f0f0f0;
        padding-left: 20px;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .settings-container {
        display: flex;
        gap: 30px;
    }

    .sidebar {
      border-radius: 19px;
      background: rgba(255, 255, 255, 0.1);   
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
      color: #fff;                
      display: flex;
      flex-direction: column;     
      justify-content: center;
      width: 250px;
      height: fit-content;
}

    .sidebar ul {
        list-style: none;
    }

    .sidebar li {
        margin-bottom: 10px;
    }

    .sidebar a {
        display: block;
        padding: 12px 15px;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        transition: background 0.3s;
    }

    .sidebar a:hover, .sidebar a.active {
        background: rgba(255, 255, 255, 0.2);
    }

    .sidebar a i {
        margin-right: 10px;
    }

    .content {
        flex: 1;
        background: rgba(255, 255, 255, 0.95);
        border-radius: 10px;
        padding: 30px;
        color: #333;
    }

    .content h2 {
        margin-bottom: 20px;
        color: #007D14;
        border-bottom: 2px solid #007D14;
        padding-bottom: 10px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 16px;
    }

    .form-group input:focus {
        border-color: #007D14;
        outline: none;
        box-shadow: 0 0 0 2px rgba(0, 125, 20, 0.2);
    }

    .btn {
        background: #007D14;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        transition: background 0.3s;
    }

    .btn:hover {
        background: #006611;
    }

    .btn-secondary {
        background: #6c757d;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 5px;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .password-strength {
        margin-top: 5px;
        height: 5px;
        border-radius: 3px;
        background: #eee;
    }

    .password-strength div {
        height: 100%;
        border-radius: 3px;
        width: 0;
        transition: width 0.3s;
    }

    .strength-weak {
        background: #ff4d4d;
        width: 33%;
    }

    .strength-medium {
        background: #ffa64d;
        width: 66%;
    }

    .strength-strong {
        background: #4dff4d;
        width: 100%;
    }

    .account-stats {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        flex: 1;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .stat-card h3 {
        font-size: 24px;
        margin-bottom: 5px;
        color: #007D14;
    }

    .stat-card p {
        color: #666;
    }

    .danger-zone {
        margin-top: 30px;
        padding: 20px;
        background: #fff5f5;
        border-radius: 8px;
        border: 1px solid #fed7d7;
    }

    .danger-zone h3 {
        color: #e53e3e;
        margin-bottom: 15px;
    }

    .btn-danger {
        background: #e53e3e;
    }

    .btn-danger:hover {
        background: #c53030;
    }

    @media (max-width: 768px) {
        .settings-container {
            flex-direction: column;
        }
        
        .sidebar {
            width: 100%;
        }
    }
</style>
</head>
<body>
<header>
    <div class="logo">BADMINTON</div>
    <div class="header-right">
        <nav>
            <ul>
                <li><a href="../index.php">Home</a></li>
                <li><a href="booking.php">Booking</a></li>
                <li><a href="events.php">Events</a></li>
            </ul>
        </nav>

        <!-- User Profile with Icon -->
        <div class="user-profile" onclick="toggleUserDropdown()">
            <div class="user-icon"><i class="fas fa-user"></i></div>
            <div class="user-name"><?php echo htmlspecialchars($username); ?></div>
            <i class="fas fa-chevron-down dropdown-icon"></i>
            <div class="user-dropdown" id="userDropdownMenu">
                <a href="account_settings.php"><i class="fas fa-cog"></i> Account Settings</a>
                <a href="history.php"><i class="fas fa-history"></i> History</a>
                <a href="../index.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<div class="container">
    <div class="settings-container">
        <div class="sidebar">
            <ul>
                <li><a href="#" class="tab-link active" data-tab="profile"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="#" class="tab-link" data-tab="password"><i class="fas fa-lock"></i> Password</a></li>
                <li><a href="#" class="tab-link" data-tab="account"><i class="fas fa-chart-bar"></i> Account Stats</a></li>
            </ul>
        </div>

        <div class="content">
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- Profile Tab -->
            <div id="profile" class="tab-content active">
                <h2>Profile Information</h2>
                <form method="post" action="account_settings.php">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="contact_number">Contact number</label>
                        <input type="tel" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn">Update Profile</button>
                </form>
            </div>

            <!-- Password Tab -->
            <div id="password" class="tab-content">
                <h2>Change Password</h2>
                <form method="post" action="account_settings.php">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required onkeyup="checkPasswordStrength()">
                        <div class="password-strength">
                            <div id="strength-meter"></div>
                        </div>
                        <small id="strength-text"></small>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn">Change Password</button>
                </form>
            </div>

            <!-- Account Stats Tab -->
            <div id="account" class="tab-content">
                <h2>Account Statistics</h2>
                <div class="account-stats">
                    <div class="stat-card">
                        <h3>
                            <?php
                            $count_sql = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ?";
                            $count_stmt = $conn->prepare($count_sql);
                            $count_stmt->bind_param("i", $user_id);
                            $count_stmt->execute();
                            $count_result = $count_stmt->get_result();
                            $total_bookings = $count_result->fetch_assoc()['total'];
                            echo $total_bookings;
                            ?>
                        </h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="stat-card">
                        <h3>
                            <?php
                            $count_sql = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'confirmed'";
                            $count_stmt = $conn->prepare($count_sql);
                            $count_stmt->bind_param("i", $user_id);
                            $count_stmt->execute();
                            $count_result = $count_stmt->get_result();
                            $confirmed_bookings = $count_result->fetch_assoc()['total'];
                            echo $confirmed_bookings;
                            ?>
                        </h3>
                        <p>Confirmed Bookings</p>
                    </div>
                    <div class="stat-card">
                        <h3>
                            <?php
                            $count_sql = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'cancelled'";
                            $count_stmt = $conn->prepare($count_sql);
                            $count_stmt->bind_param("i", $user_id);
                            $count_stmt->execute();
                            $count_result = $count_stmt->get_result();
                            $cancelled_bookings = $count_result->fetch_assoc()['total'];
                            echo $cancelled_bookings;
                            ?>
                        </h3>
                        <p>Cancelled Bookings</p>
                    </div>
                </div>

                <div class="danger-zone">
                    <h3>Danger Zone</h3>
                    <p>Once you delete your account, there is no going back. Please be certain.</p>
                    <button class="btn btn-danger" onclick="confirmDeleteAccount()">Delete Account</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Tab functionality
document.querySelectorAll('.tab-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Remove active class from all tabs and contents
        document.querySelectorAll('.tab-link').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        
        // Add active class to clicked tab and corresponding content
        this.classList.add('active');
        const tabId = this.getAttribute('data-tab');
        document.getElementById(tabId).classList.add('active');
    });
});

// User dropdown toggle
function toggleUserDropdown() {
    var menu = document.getElementById("userDropdownMenu");
    menu.style.display = (menu.style.display === "block") ? "none" : "block";
}

// Close dropdown when clicking outside
document.addEventListener("click", function(event) {
    var dropdown = document.getElementById("userDropdownMenu");
    var profile = document.querySelector(".user-profile");
    if (!profile.contains(event.target)) {
        dropdown.style.display = "none";
    }
});

// Password strength checker
function checkPasswordStrength() {
    const password = document.getElementById('new_password').value;
    const strengthMeter = document.getElementById('strength-meter');
    const strengthText = document.getElementById('strength-text');
    
    // Reset classes
    strengthMeter.className = '';
    
    if (password.length === 0) {
        strengthMeter.style.width = '0';
        strengthText.textContent = '';
        return;
    }
    
    // Check password strength
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength += 1;
    if (password.length >= 12) strength += 1;
    
    // Character variety checks
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
    if (/[0-9]/.test(password)) strength += 1;
    if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
    
    // Update UI based on strength
    if (strength <= 2) {
        strengthMeter.classList.add('strength-weak');
        strengthText.textContent = 'Weak password';
        strengthText.style.color = '#ff4d4d';
    } else if (strength <= 4) {
        strengthMeter.classList.add('strength-medium');
        strengthText.textContent = 'Medium strength';
        strengthText.style.color = '#ffa64d';
    } else {
        strengthMeter.classList.add('strength-strong');
        strengthText.textContent = 'Strong password';
        strengthText.style.color = '#4dff4d';
    }
}

// Confirm account deletion
function confirmDeleteAccount() {
    if (confirm("Are you sure you want to delete your account? This action cannot be undone.")) {
        if (confirm("This is your last chance. Are you absolutely sure?")) {
            window.location.href = "delete_account.php";
        }
    }
}
</script>
</body>
</html>