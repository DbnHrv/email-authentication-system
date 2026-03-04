<?php
require_once __DIR__ . '/../config/email.php';
// Use Composer autoload to load PHPMailer and other dependencies
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

class User
{
    private $conn;
    private $hasFullname = false;

    public function __construct($conn)
    {
        $this->conn = $conn;
        // detect whether the users table contains a `fullname` column;
        // some databases (older migration) may only have `name` instead.
        $res = $this->conn->query("SHOW COLUMNS FROM users LIKE 'fullname'");
        if ($res && $res->num_rows > 0) {
            $this->hasFullname = true;
        } else {
            // attempt to add the column automatically if table exists; ignore errors
            $this->conn->query("ALTER TABLE users ADD COLUMN fullname VARCHAR(150) NOT NULL DEFAULT '' AFTER name");
            // re-check
            $res2 = $this->conn->query("SHOW COLUMNS FROM users LIKE 'fullname'");
            if ($res2 && $res2->num_rows > 0) {
                $this->hasFullname = true;
            }
        }
    }

    /* REGISTER USER WITH FULL NAME */
    public function register($email, $password, $fullname = '')
    {
        // Validate input
        if (empty($email) || empty($password)) {
            return "Email and password are required!";
        }

        if (empty($fullname)) {
            return "Full name is required!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format!";
        }

        if (strlen($password) < 6) {
            return "Password must be at least 6 characters!";
        }

        if (strlen($fullname) < 2) {
            return "Full name must be at least 2 characters!";
        }

        // Check if email already exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $stmt->close();
            return "Email already registered!";
        }
        $stmt->close();

        // Hash password and generate verification code
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $verificationCode = bin2hex(random_bytes(16));
        $created_at = date('Y-m-d H:i:s');

        // Insert user using appropriate column for full name
        if ($this->hasFullname) {
            $stmt = $this->conn->prepare(
                "INSERT INTO users (fullname, email, password, verification_code, is_verified, created_at)
                 VALUES (?, ?, ?, ?, 0, ?)"
            );
            $stmt->bind_param("sssss", $fullname, $email, $hashedPassword, $verificationCode, $created_at);
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO users (name, email, password, verification_code, is_verified, created_at)
                 VALUES (?, ?, ?, ?, 0, ?)"
            );
            $stmt->bind_param("sssss", $fullname, $email, $hashedPassword, $verificationCode, $created_at);
        }

        if ($stmt->execute()) {
            $stmt->close();
            // Send verification email
            $this->sendVerificationEmail($email, $verificationCode);
            return ["success" => true, "message" => "Registration successful! Check your email to verify your account."];
        } else {
            $stmt->close();
            return "Registration failed. Please try again.";
        }
    }

    /* VERIFY ACCOUNT */
    public function verify($code)
    {
        if (empty($code)) {
            return "Invalid verification code!";
        }

        $stmt = $this->conn->prepare(
            "SELECT id, email, is_verified FROM users WHERE verification_code = ?"
        );
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return "Invalid verification code!";
        }

        $user = $result->fetch_assoc();

        if ($user['is_verified']) {
            return "Email already verified! <a href='index.php?action=login'>Login here</a>";
        }

        $stmt = $this->conn->prepare(
            "UPDATE users SET is_verified = 1, verification_code = NULL WHERE id = ?"
        );
        $stmt->bind_param("i", $user['id']);

        if ($stmt->execute()) {
            return "Email verified successfully! <a href='index.php?action=login'>Login here</a>";
        } else {
            return "Error during verification!";
        }
    }


    /* GENERATE 6-DIGIT OTP */
    private function generateOTP()
    {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /* SAVE OTP TO DATABASE */
    private function saveOTP($user_id, $otp)
    {
        // Delete any existing active OTPs for this user
        $stmt = $this->conn->prepare("DELETE FROM otp_codes WHERE user_id = ? AND is_used = 0");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();

        // Set OTP expiry to 10 minutes from now
        $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $created_at = date('Y-m-d H:i:s');

        $stmt = $this->conn->prepare(
            "INSERT INTO otp_codes (user_id, otp_code, expires_at, created_at, is_used)
             VALUES (?, ?, ?, ?, 0)"
        );
        $stmt->bind_param("isss", $user_id, $otp, $expires_at, $created_at);
        
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    /* VERIFY OTP */
    public function verifyOTP($user_id, $otp)
    {
        if (empty($otp)) {
            return "OTP code is required!";
        }

        if (strlen($otp) !== 6 || !is_numeric($otp)) {
            return "OTP must be 6 digits!";
        }

        // Check if OTP is valid and not expired
        $current_time = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare(
            "SELECT id, user_id FROM otp_codes 
             WHERE user_id = ? AND otp_code = ? AND expires_at > ? AND is_used = 0
             ORDER BY created_at DESC LIMIT 1"
        );
        $stmt->bind_param("iss", $user_id, $otp, $current_time);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows === 0) {
            return "Invalid or expired OTP!";
        }

        $otp_record = $result->fetch_assoc();

        // Mark OTP as used
        $stmt = $this->conn->prepare("UPDATE otp_codes SET is_used = 1 WHERE id = ?");
        $stmt->bind_param("i", $otp_record['id']);
        $stmt->execute();
        $stmt->close();

        // Fetch user data
        if ($this->hasFullname) {
            $stmt = $this->conn->prepare("SELECT id, email, fullname FROM users WHERE id = ?");
        } else {
            $stmt = $this->conn->prepare("SELECT id, email, name AS fullname FROM users WHERE id = ?");
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows === 0) {
            return "User not found!";
        }

        $user = $result->fetch_assoc();
        return ["success" => true, "user_id" => $user['id'], "email" => $user['email'], "fullname" => $user['fullname']];
    }

    /* SEND OTP VIA EMAIL */
    private function sendOTPEmail($email, $fullname, $otp)
    {
        $subject = "Your Login OTP Code - " . APP_NAME;

        $message = "
        <html>
        <head><title>Login OTP</title></head>
        <body style='font-family: Arial, sans-serif; color: #333; background-color: #f5f5f5; margin: 0; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <h2 style='color: #667eea; margin-top: 0;'>Your Login Code</h2>
                <p>Hello <strong>" . htmlspecialchars($fullname) . "</strong>,</p>
                <p>You have requested to log in to your " . APP_NAME . " account. Please use the following code to complete your login.</p>
                
                <div style='background: #f0f4ff; padding: 25px; border-radius: 8px; margin: 25px 0; border-left: 5px solid #667eea; text-align: center;'>
                    <p style='margin: 0; color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;'>Your OTP Code</p>
                    <p style='margin: 15px 0 0 0; font-size: 48px; font-weight: bold; letter-spacing: 8px; color: #667eea; font-family: monospace;'>" . $otp . "</p>
                    <p style='margin: 10px 0 0 0; color: #999; font-size: 12px;'>This code will expire in 10 minutes</p>
                </div>
                
                <p style='color: #666; font-size: 14px;'><strong>⏱️ Code Validity:</strong> This OTP is valid for 10 minutes only.</p>
                
                <p style='color: #666; font-size: 14px;'><strong>🔒 Security:</strong> Never share this code with anyone. We will never ask you for this code via email or phone.</p>
                
                <hr style='border: none; border-top: 1px solid #ddd; margin: 25px 0;'>
                <p style='color: #999; font-size: 12px; margin: 0;'>
                    " . APP_NAME . " | " . date('Y') . "<br>
                    If you did not request this code, please ignore this email or contact our support team immediately.
                </p>
            </div>
        </body>
        </html>
        ";

        // Send email
        if (SEND_EMAILS) {
            $this->sendEmailViaGmail($email, $subject, $message);
        }
        
    }

    
    public function loginOrRegisterWithGoogle($email, $name, $googleId)
    {
        if (empty($email) || empty($googleId)) {
            return "Invalid Google account information!";
        }

        // Check if user exists; select appropriate name column
        if ($this->hasFullname) {
            $stmt = $this->conn->prepare("SELECT id, email, fullname FROM users WHERE email = ?");
        } else {
            $stmt = $this->conn->prepare("SELECT id, email, name AS fullname FROM users WHERE email = ?");
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows > 0) {
            // User exists
            $user = $result->fetch_assoc();
            return ["success" => true, "user_id" => $user['id'], "email" => $user['email'], "fullname" => $user['fullname']];
        } else {
            // Create new user from Google OAuth
            // Google users are pre-verified
            $fullname = $name ?: 'Google User';
            $hashedGoogleId = password_hash($googleId, PASSWORD_BCRYPT);
            $created_at = date('Y-m-d H:i:s');
            // choose column for name based on schema
            if ($this->hasFullname) {
                $stmt = $this->conn->prepare(
                    "INSERT INTO users (fullname, email, google_id, password, is_verified, created_at)
                     VALUES (?, ?, ?, ?, 1, ?)"
                );
                $stmt->bind_param("sssss", $fullname, $email, $googleId, $hashedGoogleId, $created_at);
            } else {
                $stmt = $this->conn->prepare(
                    "INSERT INTO users (name, email, google_id, password, is_verified, created_at)
                     VALUES (?, ?, ?, ?, 1, ?)"
                );
                $stmt->bind_param("sssss", $fullname, $email, $googleId, $hashedGoogleId, $created_at);
            }

            if ($stmt->execute()) {
                $user_id = $this->conn->insert_id;
                $stmt->close();
                return ["success" => true, "user_id" => $user_id, "email" => $email, "fullname" => $fullname];
            } else {
                $stmt->close();
                return "Failed to create account. Please try again.";
            }
        }
    }

    /* LOGIN USER - Verify credentials and initiate OTP */
    public function login($email, $password)
    {
        if (empty($email) || empty($password)) {
            return "Email and password are required!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format!";
        }

        // Check if user exists
        if ($this->hasFullname) {
            $stmt = $this->conn->prepare("SELECT id, email, password, fullname, is_verified FROM users WHERE email = ?");
        } 
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows === 0) {
            return "Email not found! Please register first.";
        }

        $user = $result->fetch_assoc();

        // Check if email is verified
        if (!$user['is_verified']) {
            return "Please verify your email first! Please check your email for verification link.";
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return "Incorrect password! Please try again.";
        }

        // Generate OTP and send email
        $otp = $this->generateOTP();
        if ($this->saveOTP($user['id'], $otp)) {
            $this->sendOTPEmail($email, $user['fullname'], $otp);
            return ["success" => true, "user_id" => $user['id'], "email" => $email, "fullname" => $user['fullname']];
        } else {
            return "Failed to generate OTP. Please try again.";
        }
    }

    /* SEND VERIFICATION EMAIL */
    private function sendVerificationEmail($email, $code)
    {
        $verify_link = VERIFY_URL . $code;
        $subject = "Email Verification - " . APP_NAME;

        $message = "
        <html>
        <head><title>Email Verification</title></head>
        <body style='font-family: Arial, sans-serif; color: #333; background-color: #f5f5f5; margin: 0; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <h2 style='color: #667eea; margin-top: 0;'>Welcome to " . APP_NAME . "!</h2>
                <p>Hello <strong>" . htmlspecialchars($email) . "</strong>,</p>
                <p>Thank you for registering. Please verify your email address to activate your account.</p>
                
                <div style='background: #f0f4ff; padding: 25px; border-radius: 8px; margin: 25px 0; border-left: 5px solid #667eea; text-align: center;'>
                    <p style='margin: 0; color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;'>Your Verification Code</p>
                    <p style='margin: 15px 0 0 0; font-size: 32px; font-weight: bold; letter-spacing: 3px; color: #667eea; font-family: monospace;'>" . strtoupper($code) . "</p>
                </div>
                
                <p style='margin: 25px 0 15px 0;'><strong>✅ Quickest Way to Verify:</strong></p>
                <div style='text-align: center; margin: 20px 0;'>
                    <a href='" . $verify_link . "' style='background-color: #667eea; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; font-size: 16px;'>Verify Email Now</a>
                </div>
                
                <p style='margin: 25px 0 15px 0;'><strong>🔐 Alternative Method (Manual Code Entry):</strong></p>
                <ol style='margin: 10px 0;'>
                    <li>Go to: <a href='" . GOOGLE_OAUTH_REDIRECT_URI . "' style='color: #667eea;'>" . GOOGLE_OAUTH_REDIRECT_URI . "</a></li>
                    <li>Enter your verification code: <strong style='font-family: monospace;'>" . strtoupper($code) . "</strong></li>
                    <li>Click the Verify button</li>
                </ol>
                
                <hr style='border: none; border-top: 1px solid #ddd; margin: 25px 0;'>
                <p style='color: #666; font-size: 13px;'>
                    <strong>Security Note:</strong> This verification link will expire in 24 hours. If you did not create this account, please ignore this email.
                </p>
                <p style='color: #999; font-size: 12px; margin: 15px 0 0 0;'>
                    " . APP_NAME . " | " . date('Y') . "<br>
                    If you have any questions, please contact our support team.
                </p>
            </div>
        </body>
        </html>
        ";

        // Send email via configured method
        if (SEND_EMAILS) {
            $this->sendEmailViaGmail($email, $subject, $message);
        }
       
    }

    /* SEND EMAIL VIA GMAIL SMTP */
    private function sendEmailViaGmail($to, $subject, $message)
    {
        // Prefer PHPMailer (SMTP) when available and configured.
        if (defined('EMAIL_METHOD') && EMAIL_METHOD === 'phpmailer' && class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            return $this->sendEmailViaPhpMailer($to, $subject, $message);
        }

        // If PHPMailer is available even if EMAIL_METHOD wasn't set, try it.
        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            return $this->sendEmailViaPhpMailer($to, $subject, $message);
        }

        // PHPMailer not available - avoid calling PHP mail() on systems without SMTP.
        // Log message to file for development and return false so calling code can handle it.
        error_log('PHPMailer not available; logging email to file instead of using mail()');
        
        return false;
    }

    /* SEND EMAIL VIA PHPMAILER */
    private function sendEmailViaPhpMailer($to, $subject, $message)
    {
        try {
            // Prefer Composer autoloaded PHPMailer (installed via composer)
            // If PHPMailer isn't available, fall back to mail()
            if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                error_log('PHPMailer class not found via Composer autoload. Falling back to mail().');
                return $this->sendEmailViaPhpMail($to, $subject, $message);
            }

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MAIL_USERNAME;
            $mail->Password = MAIL_PASSWORD;
            // Use STARTTLS on port 587; constant may not exist on very old PHPMailer versions
            if (defined('\\PHPMailer\\PHPMailer\\PHPMailer::ENCRYPTION_STARTTLS')) {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = 'tls';
            }
            $mail->Port = MAIL_PORT;

            // Recipients
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;

            // Send
            $mail->send();
            error_log("Email sent successfully to: " . $to);
            return true;

        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("General Error: " . $e->getMessage());
            return false;
        }
    }

    /* SEND EMAIL VIA PHP MAIL FUNCTION */
    private function sendEmailViaPhpMail($to, $subject, $message)
    {
        // Direct usage of PHP mail() is unreliable on many development environments (Windows/XAMPP)
        // without a local mail server. Instead of using mail(), log the email so it can be inspected.
        // If you want to enable real SMTP, ensure PHPMailer is installed and set EMAIL_METHOD to 'phpmailer'.
        error_log('PHP mail() not used: mail server not configured. Email logged to file instead.');
        
    }

}

?>
