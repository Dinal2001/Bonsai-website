<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$database = new Database();
$db = $database->connect();

$message = '';
$success = false;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    
    // Validation
    if (empty($username) || empty($email)) {
        $message = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } else {
        // Check if username or email already exists for other users
        $check_stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE (Username = ? OR Email = ?) AND UserID != ?");
        $check_stmt->execute([$username, $email, $_SESSION['user_id']]);
        $count = $check_stmt->fetchColumn();
        
        if ($count > 0) {
            $message = 'Username or email already exists.';
        } else {
            // Update profile
            $update_stmt = $db->prepare("UPDATE users SET Username = ?, Email = ? WHERE UserID = ?");
            
            if ($update_stmt->execute([$username, $email, $_SESSION['user_id']])) {
                $_SESSION['username'] = $username; // Update session
                $message = 'Profile updated successfully!';
                $success = true;
            } else {
                $message = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Get user information
$user_stmt = $db->prepare("SELECT * FROM users WHERE UserID = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics (if regular user)
$stats = [];
if (!isAdmin()) {
    // Could add user-specific stats here like favorite plants, recent activity, etc.
    $stats['member_since'] = date('F j, Y', strtotime($user_info['CreatedAt']));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - SL Bonsai</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🌱 SL Bonsai</h1>
                </div>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <?php if (isAdmin()): ?>
                            <li><a href="admin/dashboard.php">Admin Dashboard</a></li>
                        <?php endif; ?>
                        <li><a href="user_profile.php">Profile</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="card">
                <h2>👤 Profile</h2>
                
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
                    <!-- Profile Information -->
                    <div>
                        <h3>Profile Information</h3>
                        
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="username">Username:</label>
                                <input type="text" id="username" name="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_info['Username']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address:</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_info['Email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Account Role:</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo ucfirst($user_info['Role']); ?>" readonly style="background: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>Member Since:</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo date('F j, Y', strtotime($user_info['CreatedAt'])); ?>" 
                                       readonly style="background: #f8f9fa;">
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                Update Profile
                            </button>
                        </form>
                    </div>
                    
                    <!-- Account Actions -->
                    <div>
                        <h3>Account Actions</h3>
                        
                        <div class="action-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem;">
                            <h4 style="margin-top: 0; color: #2c5530;">🔒 Security</h4>
                            <p style="color: #666; margin-bottom: 1rem;">Keep your account secure by changing your password regularly.</p>
                            <a href="change_password.php" class="btn btn-warning">Change Password</a>
                        </div>
                        
                        <?php if (isAdmin()): ?>
                        <div class="action-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem;">
                            <h4 style="margin-top: 0; color: #2c5530;">⚡ Admin Panel</h4>
                            <p style="color: #666; margin-bottom: 1rem;">Manage plants, species, and suppliers from the admin dashboard.</p>
                            <a href="admin/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                        </div>
                        <?php endif; ?>
                        
                        <div class="action-card" style="border: 1px solid #dc3545; border-radius: 8px; padding: 1.5rem;">
                            <h4 style="margin-top: 0; color: #dc3545;">🚪 Account</h4>
                            <p style="color: #666; margin-bottom: 1rem;">Sign out of your account securely.</p>
                            <a href="logout.php" class="btn btn-danger" onclick="return confirm('Are you sure you want to log out?')">
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Account Statistics -->
                <?php if (!isAdmin()): ?>
                <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #eee;">
                    <h3>Account Statistics</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1rem;">
                        <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center;">
                            <div style="font-size: 2rem; color: #4a7c59;">📅</div>
                            <h4 style="margin: 0.5rem 0; color: #2c5530;">Member Since</h4>
                            <p style="margin: 0; color: #666;"><?php echo date('F Y', strtotime($user_info['CreatedAt'])); ?></p>
                        </div>
                        
                        <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center;">
                            <div style="font-size: 2rem; color: #4a7c59;">👤</div>
                            <h4 style="margin: 0.5rem 0; color: #2c5530;">Account Type</h4>
                            <p style="margin: 0; color: #666;">Regular User</p>
                        </div>
                        
                        <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center;">
                            <div style="font-size: 2rem; color: #4a7c59;">🔒</div>
                            <h4 style="margin: 0.5rem 0; color: #2c5530;">Account Status</h4>
                            <p style="margin: 0; color: #28a745; font-weight: bold;">Active</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Sl Bonsai. All rights reserved.</p>
        </div>
    </footer>

    <style>
    .action-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .action-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    
    .stat-card {
        transition: transform 0.2s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
    }
    
    @media (max-width: 768px) {
        .container > .card > div[style*="grid-template-columns"] {
            grid-template-columns: 1fr !important;
        }
    }
    </style>
</body>
</html>