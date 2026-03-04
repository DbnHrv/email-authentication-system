<?php
// OAuth callback for Google Sign-In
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
    $_SESSION['oauth_error'] = "Login failed: could not connect to database.";
    header('Location: ../index.php?action=login');
    exit();
}

// Verify we got an authorization code
if (empty($_GET['code'])) {
    error_log("OAuth Error: No authorization code received");
    $_SESSION['oauth_error'] = "Authorization failed: no code received from Google. Check redirect URI.";
    header('Location: ../index.php?action=login');
    exit();
}

// Check for errors from Google
if (isset($_GET['error'])) {
    error_log("Google OAuth Error: " . $_GET['error'] . " - " . ($_GET['error_description'] ?? ''));
    http_response_code(400);
    $_SESSION['oauth_error'] = "Google OAuth error: " . ($_GET['error_description'] ?? $_GET['error']);
    header('Location: ../index.php?action=login');
    exit();
}

// CSRF protection: verify state if provided
if (isset($_GET['state'])) {
    if (!isset($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
        error_log("OAuth state mismatch");
        $_SESSION['oauth_error'] = "Invalid OAuth state. Please try again.";
        header('Location: ../index.php?action=login');
        exit();
    }
}

try {
    $client = new Google_Client();
    $client->setClientId(GOOGLE_OAUTH_CLIENT_ID);
    $client->setClientSecret(GOOGLE_OAUTH_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_OAUTH_REDIRECT_URI);
    $client->addScope(['email', 'profile']);

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (isset($token['error'])) {
        throw new Exception('Token Error: ' . $token['error']);
    }

    $client->setAccessToken($token);
    $google_oauth = new Google_Service_Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $email = $google_account_info->email ?? '';
    $fullname = $google_account_info->name ?? '';
    $google_id = $google_account_info->id ?? '';

    if (empty($email)) {
        throw new Exception('Could not retrieve email from Google account.');
    }

    $userModel = new User($conn);
    $result = $userModel->loginOrRegisterWithGoogle($email, $fullname, $google_id);

    if (is_array($result) && isset($result['email'])) {
        // Success - set session and redirect to welcome (then home)
        $_SESSION['user'] = $result['email'];
        $_SESSION['email'] = $result['email'];
        // user model returns 'fullname' key; set both for compatibility
        $_SESSION['name'] = $result['fullname'] ?? ($result['name'] ?? '');
        $_SESSION['fullname'] = $result['fullname'] ?? ($result['name'] ?? '');
        $_SESSION['oauth_user'] = true;

        // Clear the CSRF state token
        unset($_SESSION['oauth_state']);

        error_log('Successful Google OAuth login for: ' . $email);
        header('Location: ../index.php?action=welcome');
        exit();
    } else {
        throw new Exception($result ?? 'Failed to process Google login');
    }

} catch (Exception $e) {
    error_log('OAuth2 Callback Error: ' . $e->getMessage());
    $_SESSION['oauth_error'] = 'Login failed: ' . $e->getMessage();
    header('Location: ../index.php?action=login');
    exit();
}

?>
