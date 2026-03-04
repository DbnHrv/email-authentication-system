<?php
if (!isset($_SESSION['user'])) {
    header("Location: index.php?action=login");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Email Authentication</title>
    <link rel="stylesheet" href="<?php echo dirname($_SERVER['PHP_SELF']); ?>/../public/style.css">
</head>
<body>
    <div class="container">
        <div class="home-card">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?>! 👋</h2>
            
            <div class="user-info">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 8px; color: white; text-align: center; margin-bottom: 30px;">
                    <h3 style="margin-top: 0; font-size: 24px;">Account Details</h3>
                    <div style="margin: 20px 0;">
                        <p style="margin: 0 0 5px 0; font-size: 12px; opacity: 0.9;">Full Name</p>
                        <p style="margin: 0; font-size: 20px; font-weight: bold;"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?></p>
                    </div>
                    <div style="margin: 20px 0;">
                        <p style="margin: 0 0 5px 0; font-size: 12px; opacity: 0.9;">Email Address</p>
                        <p style="margin: 0; font-size: 18px; word-break: break-all;"><?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="home-content">
                <h3>✅ You are successfully logged in!</h3>
                <p>Your account has been verified and you have successfully completed the secure login process.</p>
                
                <div class="features">
                    <h4>🔒 Security Features Enabled:</h4>
                    <ul>
                        <li>✓ Email verification completed</li>
                        <li>✓ Password protection with bcrypt hashing</li>
                        <li>✓ OTP-based login verification</li>
                        <li>✓ Secure session management</li>
                        <li>✓ Account data protection</li>
                    </ul>
                </div>
                
                <div style="background: #e8f5e9; padding: 20px; border-radius: 8px; border-left: 4px solid #4caf50; margin: 20px 0;">
                    <h4 style="margin-top: 0; color: #2e7d32;">🎉 Welcome to Email Authentication System</h4>
                    <p style="margin: 0; color: #388e3c;">You have successfully completed all authentication steps:</p>
                    <ol style="color: #388e3c; margin: 10px 0 0 20px;">
                        <li>Registered your account with full name and password</li>
                        <li>Verified your email address via verification link</li>
                        <li>Logged in with email and password</li>
                        <li>Completed OTP verification</li>
                    </ol>
                </div>
            </div>
            
            <a href="index.php?action=logout" class="btn logout-btn">🚪 Logout</a>
        </div>
    </div>
</body>
</html>
