<?php
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private $userModel;
    public function __construct($conn)
    {
        $this->userModel = new User($conn);
    }

    public function register($email, $password, $fullname = '')
    {
        return $this->userModel->register($email, $password, $fullname);
    }

    public function verify($code)
    {
        return $this->userModel->verify($code);
    }

    public function login($email, $password)
    {
        $result = $this->userModel->login($email, $password);
        if (is_array($result) && isset($result['success']) && $result['success']) {
            // Store user info temporarily for OTP verification
            $_SESSION['otp_user_id'] = $result['user_id'];
            $_SESSION['otp_email'] = $result['email'];
            $_SESSION['otp_fullname'] = $result['fullname'];
            $_SESSION['otp_pending'] = true;
            return ["success" => true, "message" => "OTP sent to your email. Please enter it to continue."];
        }
        return $result;
    }

    public function verifyOTP($user_id, $otp)
    {
        $result = $this->userModel->verifyOTP($user_id, $otp);
        if (is_array($result) && isset($result['success']) && $result['success']) {
            // Clear OTP session vars
            unset($_SESSION['otp_user_id']);
            unset($_SESSION['otp_email']);
            unset($_SESSION['otp_fullname']);
            unset($_SESSION['otp_pending']);
            
            // Set user as logged in
            $_SESSION['user'] = $result['email'];
            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['email'] = $result['email'];
            $_SESSION['fullname'] = $result['fullname'];
            return ["success" => true, "message" => "Login successful!"];
        }
        return $result;
    }

    // $name parameter is the full name returned by Google; we treat it as the
    // `fullname` field when storing in our users table.
    public function loginWithGoogle($email, $name, $googleId)
    {
        $result = $this->userModel->loginOrRegisterWithGoogle($email, $name, $googleId);
        if (is_array($result) && isset($result['success']) && $result['success']) {
            // Google users skip OTP (trust provider)
            $_SESSION['user'] = $result['email'];
            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['email'] = $result['email'];
            $_SESSION['fullname'] = $result['fullname'];
            $_SESSION['oauth_user'] = true;
            return $result;
        }
        return $result;
    }

    public function logout()
    {
        session_destroy();
        header("Location: index.php?action=login");
        exit();
    }
}
?>

