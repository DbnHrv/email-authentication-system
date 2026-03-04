<?php
define('EMAIL_FROM', 'doblonharvey12@gmail.com');
define('EMAIL_FROM_NAME', 'Email Authentication System');

// Database Configuration (can also be set in config/db.php)

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'midterm_exam');

// Application Settings
define('VERIFICATION_LINK_EXPIRY', 24); // Hours
define('PASSWORD_MIN_LENGTH', 6);

// Session Settings
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// Google OAuth Configuration
define('GOOGLE_OAUTH_CLIENT_ID', '');
define('GOOGLE_OAUTH_CLIENT_SECRET', '');
// Redirect URI used by Google must exactly match the one registered in Google Cloud Console
// Callback file is located in the `core/` folder.
define('GOOGLE_OAUTH_REDIRECT_URI', '');

