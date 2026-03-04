<?php
// Welcome page for OAuth/Google Sign-In users
// Auto-redirects to home after 5 seconds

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
    <title>Welcome - Email Authentication System</title>
    <link rel="stylesheet" href="<?php echo dirname($_SERVER['PHP_SELF']); ?>/../public/style.css">
    <style>
        .welcome-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .welcome-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .welcome-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 0.8s ease infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .welcome-card h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .welcome-card p {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .user-profile {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
            text-align: left;
        }

        .profile-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .profile-row:last-child {
            border-bottom: none;
        }

        .profile-label {
            font-weight: 600;
            color: #555;
        }

        .profile-value {
            color: #333;
        }

        .redirect-info {
            margin-top: 30px;
            padding: 15px;
            background: #e8f4f8;
            border-left: 4px solid #00bcd4;
            border-radius: 5px;
            text-align: center;
        }

        .redirect-info p {
            margin: 0;
            font-size: 14px;
            color: #00838f;
        }

        .countdown {
            font-size: 24px;
            font-weight: bold;
            color: #00bcd4;
            margin-top: 10px;
        }

        .redirect-btn {
            margin-top: 20px;
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .redirect-btn:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <div class="welcome-card">
            <div class="welcome-icon">👋</div>
            
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?>!</h1>
            
            <p>Your Google account has been successfully authenticated.</p>

            <div class="user-profile">
                <div class="profile-row">
                    <span class="profile-label">👤 Name:</span>
                    <span class="profile-value"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Unknown'); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">📧 Email:</span>
                    <span class="profile-value"><?php echo htmlspecialchars($_SESSION['email'] ?? 'Unknown'); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">✅ Status:</span>
                    <span class="profile-value" style="color: #4caf50; font-weight: 600;">Verified</span>
                </div>
            </div>

            <div class="redirect-info">
                <p>Redirecting to your dashboard...</p>
                <div class="countdown" id="countdown">5</div>
            </div>

            <a href="index.php?action=home" class="redirect-btn">Go to Dashboard Now →</a>
        </div>
    </div>

    <script>
        let seconds = 5;
        const countdownEl = document.getElementById('countdown');

        // Update countdown every second
        const interval = setInterval(function() {
            seconds--;
            countdownEl.textContent = seconds;

            if (seconds <= 0) {
                clearInterval(interval);
                // Redirect to home
                window.location.href = 'index.php?action=home';
            }
        }, 1000);
    </script>
</body>
</html>
