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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'Please fill in all fields.';
    } elseif ($new_password !== $confirm_password) {
        $message = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $message = 'New password must be at least 6 characters long.';
    } elseif ($current_password === $new_password) {
        $message = 'New password must be different from current password.';
    } else {
        // Verify current password
        $stmt = $db->prepare("SELECT PasswordHash FROM users WHERE UserID = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($current_password, $user['PasswordHash'])) {
            // Update password
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $db->prepare("UPDATE users SET PasswordHash = ? WHERE UserID = ?");
            
            if ($update_stmt->execute([$new_hash, $_SESSION['user_id']])) {
                $message = 'Password changed successfully! You can now use your new password to log in.';
                $success = true;
                
                // Safe logging (won’t crash if activity_log doesn’t exist)
                try {
                    $log_stmt = $db->prepare("
                        INSERT INTO activity_log (UserID, Action, Details, IPAddress) 
                        VALUES (?, 'password_change', 'Password changed by user', ?)
                    ");
                    $log_stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'] ?? 'Unknown']);
                } catch (PDOException $e) {
                    // Skip logging if table doesn’t exist
                    // Uncomment this for debugging:
                    // error_log("Activity log error: " . $e->getMessage());
                }
            } else {
                $message = 'Failed to update password. Please try again.';
            }
        } else {
            $message = 'Current password is incorrect.';
        }
    }
}

// Get user info for display
$user_stmt = $db->prepare("SELECT Username, Email, Role FROM users WHERE UserID = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - SL Bonsai</title>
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
            <div class="auth-container" style="max-width: 500px;">
                <div class="auth-card">
                    <h2>Change Password</h2>
                    
                    <div class="user-info" style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($user_info['Username']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($user_info['Email']); ?></p>
                        <p><strong>Role:</strong> <?php echo ucfirst($user_info['Role']); ?></p>
                    </div>
                    
                    <?php if (!empty($message)): ?>
                        <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!$success): ?>
                    <form method="POST" action="" id="changePasswordForm">
                        <div class="form-group">
                            <label for="current_password">Current Password:</label>
                            <div style="position: relative;">
                                <input type="password" id="current_password" name="current_password" 
                                       class="form-control" required style="padding-right: 50px;">
                                <button type="button" class="password-toggle" onclick="togglePassword('current_password')"
                                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); 
                                               background: none; border: none; cursor: pointer; font-size: 1.2rem;">
                                    👁️
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password:</label>
                            <div style="position: relative;">
                                <input type="password" id="new_password" name="new_password" 
                                       class="form-control" required minlength="6" style="padding-right: 50px;">
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password')"
                                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); 
                                               background: none; border: none; cursor: pointer; font-size: 1.2rem;">
                                    👁️
                                </button>
                            </div>
                            <small style="color: #666;">Minimum 6 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password:</label>
                            <div style="position: relative;">
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       class="form-control" required minlength="6" style="padding-right: 50px;">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')"
                                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); 
                                               background: none; border: none; cursor: pointer; font-size: 1.2rem;">
                                    👁️
                                </button>
                            </div>
                        </div>
                        
                        <div class="password-strength" id="passwordStrength" style="margin: 1rem 0; display: none;">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <p class="strength-text" id="strengthText"></p>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            Change Password
                        </button>
                    </form>
                    
                    <div class="password-tips" style="margin-top: 2rem; padding: 1rem; background: #fff3cd; border-radius: 4px;">
                        <h4 style="margin-bottom: 0.5rem; color: #856404;">Password Security Tips:</h4>
                        <ul style="margin: 0; padding-left: 1.5rem; color: #856404;">
                            <li>Use at least 6 characters (8+ recommended)</li>
                            <li>Include both uppercase and lowercase letters</li>
                            <li>Add numbers and special characters</li>
                            <li>Avoid common words or personal information</li>
                            <li>Don't reuse old passwords</li>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <div class="auth-links">
                        <p><a href="<?php echo isAdmin() ? 'admin/dashboard.php' : 'user_profile.php'; ?>">← Back to <?php echo isAdmin() ? 'Dashboard' : 'Profile'; ?></a></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 SL Bonsai. All rights reserved.</p>
        </div>
    </footer>

    <script>
    // Password visibility toggle
    function togglePassword(inputId) {
        const input = document.getElementById(inputId);
        const button = input.nextElementSibling;
        
        if (input.type === 'password') {
            input.type = 'text';
            button.textContent = '🙈';
        } else {
            input.type = 'password';
            button.textContent = '👁️';
        }
    }

    // Password strength checker
    document.addEventListener('DOMContentLoaded', function() {
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthDiv = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');

        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = [];

            if (password.length >= 6) strength += 20;
            else feedback.push('at least 6 characters');

            if (password.length >= 8) strength += 10;
            
            if (/[a-z]/.test(password)) strength += 20;
            else feedback.push('lowercase letters');
            
            if (/[A-Z]/.test(password)) strength += 20;
            else feedback.push('uppercase letters');
            
            if (/[0-9]/.test(password)) strength += 15;
            else feedback.push('numbers');
            
            if (/[^A-Za-z0-9]/.test(password)) strength += 15;
            else feedback.push('special characters');

            return { strength, feedback };
        }

        function updateStrengthIndicator(password) {
            if (password.length === 0) {
                strengthDiv.style.display = 'none';
                return;
            }

            strengthDiv.style.display = 'block';
            const result = checkPasswordStrength(password);
            
            strengthFill.style.width = result.strength + '%';
            
            let color, text;
            if (result.strength < 40) {
                color = '#dc3545';
                text = 'Weak - Add: ' + result.feedback.join(', ');
            } else if (result.strength < 70) {
                color = '#ffc107';
                text = 'Fair - Consider adding: ' + result.feedback.join(', ');
            } else if (result.strength < 90) {
                color = '#28a745';
                text = 'Good';
            } else {
                color = '#28a745';
                text = 'Excellent';
            }
            
            strengthFill.style.backgroundColor = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
        }

        newPasswordInput.addEventListener('input', function() {
            updateStrengthIndicator(this.value);
        });

        // Form validation
        document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match!');
                confirmPasswordInput.focus();
            }
        });

        // Real-time password match checking
        confirmPasswordInput.addEventListener('input', function() {
            const newPassword = newPasswordInput.value;
            const confirmPassword = this.value;
            
            if (confirmPassword.length > 0) {
                if (newPassword === confirmPassword) {
                    this.style.borderColor = '#28a745';
                } else {
                    this.style.borderColor = '#dc3545';
                }
            } else {
                this.style.borderColor = '#ddd';
            }
        });
    });
    </script>
</body>
</html>
