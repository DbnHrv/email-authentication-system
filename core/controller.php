<?php
// Session Security Settings (must be before session_start)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.use_strict_mode', 1);

session_start();

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/user.php';

// ensure database is reachable before doing anything else
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    error_log("Database connection failed in OAuth callback: " . $conn->connect_error);
    // redirect back with a clear error message
    $_SESSION['oauth_error'] = "Login failed: could not connect to database.";
    header('Location: ../index.php?action=login');
    exit();
}

// Verify we got an authorization code; if not, report and redirect rather than die
if (empty($_GET['code'])) {
    error_log("OAuth Error: No authorization code received");
    $_SESSION['oauth_error'] = "Authorization failed: no code received from Google. Check redirect URI.";
    header('Location: ../index.php?action=login');
    exit();
}

// Optionally verify state parameter if present
if (isset($_GET['state'])) {
    error_log("OAuth State received from Google: " . substr($_GET['state'], 0, 20) . "...");
}

// Check for errors
if (isset($_GET['error'])) {
    error_log("Google OAuth Error: " . $_GET['error'] . " - " . ($_GET['error_description'] ?? ''));
    http_response_code(400);
    die('Error: ' . htmlspecialchars($_GET['error']) . '. ' . htmlspecialchars($_GET['error_description'] ?? ''));
}

try {
    // Initialize Google Client
    $client = new Google_Client();  
    $client->setClientId(GOOGLE_OAUTH_CLIENT_ID);
    $client->setClientSecret(GOOGLE_OAUTH_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_OAUTH_REDIRECT_URI);
    $client->addScope(array("email", "profile"));

    // Exchange authorization code for access token
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (isset($token['error'])) {
        throw new Exception("Token Error: " . $token['error']);
    }

    // Set the access token
    $client->setAccessToken($token);

    // Get user information
    $google_oauth = new Google_Service_Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $email = $google_account_info->email;
    // Google returns a full name which we map directly to our "fullname" field
    $fullname = $google_account_info->name;
    $google_id = $google_account_info->id;

    // Validate email
    if (empty($email)) {
        throw new Exception("Could not retrieve email from Google account.");
    }

    // Create User model and handle OAuth login/registration
    $userModel = new User($conn);
    // pass the full name obtained from Google (see table column `fullname`)
    $result = $userModel->loginOrRegisterWithGoogle($email, $fullname, $google_id);

    if (is_array($result) && isset($result['email'])) {
        // Success - set session and redirect
        $_SESSION['user'] = $result['email'];
        $_SESSION['email'] = $result['email'];
        // user model returns 'fullname' key; set both for compatibility
        $_SESSION['name'] = $result['fullname'] ?? ($result['name'] ?? '');
        $_SESSION['fullname'] = $result['fullname'] ?? ($result['name'] ?? '');
        $_SESSION['oauth_user'] = true;
        
        // Clear the CSRF state token
        unset($_SESSION['oauth_state']);

        // Log the successful OAuth login
        error_log("Successful Google OAuth login for: " . $email);
        
        header('Location: ../index.php?action=home');
        exit();
    } else {
        // Error occurred
        throw new Exception($result ?? "Failed to process Google login");
    }

} catch (Exception $e) {
    error_log("OAuth2 Callback Error: " . $e->getMessage());
    $_SESSION['oauth_error'] = "Login failed: " . $e->getMessage();
    header('Location: ../index.php?action=login');
    exit();
}
?>