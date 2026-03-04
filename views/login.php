<?php
if (isset($_SESSION['user'])) {
    header("Location: index.php?action=home");
    exit();
}

require __DIR__ . '/../vendor/autoload.php';
//require __DIR__ . '/../config/config.php';
if (isset($_SESSION['email'])) {
    header("Location: index.php?action=home");
    exit();
}

// Initialize Google Client
$client = new Google_Client();
$client->setClientId(GOOGLE_OAUTH_CLIENT_ID);
$client->setClientSecret(GOOGLE_OAUTH_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_OAUTH_REDIRECT_URI);
$client->addScope(array("email", "profile"));

// Generate auth URL with state for CSRF protection
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;
$login_url = $client->createAuthUrl();
$login_url .= '&state=' . urlencode($state);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Email Authentication</title>
    <link rel="stylesheet" href="<?php echo dirname($_SERVER['PHP_SELF']); ?>/../public/style.css">
    <style>
        .oauth-divider {
            display: flex;
            align-items: center;
            margin: 30px 0 20px 0;
            gap: 10px;
        }
        .oauth-divider::before,
        .oauth-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background-color: #ddd;
        }
        .oauth-divider span {
            font-size: 13px;
            color: #999;
            font-weight: 500;
            white-space: nowrap;
        }
        .google-signin-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            padding: 12px 16px;
            background-color: #ffffff;
            border: 2px solid #dadce0;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 500;
            color: #3c4043;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            box-sizing: border-box;
        }
        .google-signin-btn:hover {
            background-color: #f8f9fa;
            border-color: #d2d3d4;
            box-shadow: 0 1px 4px rgba(60, 64, 67, 0.3);
        }
        .google-signin-btn:active {
            background-color: #f1f3f4;
        }
        .google-signin-btn svg {
            width: 20px;
            height: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="auth-card">
            <h2>Login</h2>
            <?php
            // show any message returned by POST actions
            if (isset($message)): 
                if (is_array($message) && isset($message['success'])): ?>
                    <div class="message success">
                        ✅ <?php echo htmlspecialchars($message['message']); ?><br>
                        <small>Redirecting to OTP verification...</small>
                    </div>
                <?php else: ?>
                    <div class="message error">❌ <?php echo htmlspecialchars($message); ?></div>
                <?php endif;
            endif;

            // display OAuth-specific error stored in session (then clear it)
            if (!empty($_SESSION['oauth_error'])): ?>
                <div class="message error">⚠️ <?php echo htmlspecialchars($_SESSION['oauth_error']); ?></div>
                <?php unset($_SESSION['oauth_error']); ?>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" name="email" id="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" name="password" id="password" required>
                </div>
                
                <button type="submit" class="btn">Login</button>
            </form>
            
            <p class="switch-form">
                Don't have an account? <a href="index.php?action=register">Register here</a>
            </p>

            <!-- Google OAuth Section -->
            <div class="oauth-divider">
                <span>OR</span>
            </div>

            <a href="<?php echo htmlspecialchars($login_url); ?>" class="google-signin-btn">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                <span>Sign in with Google</span>
            </a>

        </div>
    </div>
</body>
</html>
