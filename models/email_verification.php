<?php
require_once __DIR__ . '/../config/email.php';
    /* RESEND VERIFICATION EMAIL */
    interface Email_verification
    {
        public function resendVerificationEmail($email);
    }
    {
        // Validate email
        if (empty($email)) {
            return "Email is required!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format!";
        }

        // Check if email exists
        $stmt = $this->conn->prepare(
            "SELECT id, email, is_verified, verification_code FROM users WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return "Email not found! Please register first.";
        }

        $user = $result->fetch_assoc();

        // Check if already verified
        if ($user['is_verified']) {
            return "Your email is already verified! You can login now.";
        }

        // Generate new verification code
        $newCode = bin2hex(random_bytes(16));

        // Update verification code in database
        $stmt = $this->conn->prepare(
            "UPDATE users SET verification_code = ? WHERE id = ?"
        );
        $stmt->bind_param("si", $newCode, $user['id']);

        if ($stmt->execute()) {
            // Send new verification email
            $this->sendVerificationEmail($email, $newCode);
            return ["success" => true, "message" => "Verification email sent! Check your email (including spam folder) for the verification code."];
        } else {
            return "Failed to resend verification email. Please try again.";
        }
    }

    ?>