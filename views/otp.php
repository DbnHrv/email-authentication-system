<?php
if (!isset($_SESSION['otp_pending'])) {
    header("Location: index.php?action=login");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Email Authentication</title>
    <link rel="stylesheet" href="<?php echo dirname($_SERVER['PHP_SELF']); ?>/../public/style.css">
    <style>
        .otp-input-container {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 30px 0;
        }
        
        .otp-input {
            width: 50px;
            height: 50px;
            font-size: 24px;
            text-align: center;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-weight: bold;
            transition: border-color 0.3s;
        }
        
        .otp-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .otp-single-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 18px;
            letter-spacing: 10px;
            text-align: center;
            font-weight: bold;
            font-family: monospace;
            transition: border-color 0.3s;
        }
        
        .otp-single-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .otp-timer {
            text-align: center;
            color: #999;
            font-size: 14px;
            margin: 15px 0;
        }
        
        .otp-timer.warning {
            color: #ff9800;
            font-weight: bold;
        }
        
        .otp-timer.danger {
            color: #f44336;
            font-weight: bold;
        }
        
        .resend-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .resend-link a, .resend-link button {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
            background: none;
            padding: 0;
        }
        
        .resend-link a:hover, .resend-link button:hover {
            text-decoration: underline;
        }
        
        .resend-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="auth-card">
            <h2>Verify Your Login</h2>
            
            <div style="background: #f0f4ff; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #667eea;">
                <p style="margin: 0; color: #555;"><strong>📧 OTP Code Sent</strong></p>
                <p style="margin: 8px 0 0 0; color: #777; font-size: 14px;">We've sent a 6-digit code to <strong><?php echo htmlspecialchars($_SESSION['otp_email']); ?></strong></p>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="message <?php echo is_array($message) && isset($message['success']) && $message['success'] ? 'success' : 'error'; ?>">
                    <?php echo is_array($message) ? htmlspecialchars($message['message']) : htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="otp">Enter 6-Digit OTP:</label>
                    <input type="text" 
                           name="otp" 
                           id="otp" 
                           class="otp-single-input"
                           placeholder="000000" 
                           maxlength="6"
                           pattern="[0-9]{6}"
                           required 
                           autofocus
                           inputmode="numeric">
                    <small>Check your email for the verification code</small>
                </div>
                
                <div class="otp-timer" id="timer">
                    ⏱️ Code expires in: <span id="countdown">10:00</span>
                </div>
                
                <button type="submit" class="btn">✓ Verify OTP</button>
            </form>
            
            <div class="resend-link">
                <p style="margin: 20px 0 10px 0; color: #666; font-size: 14px;">Didn't receive the code?</p>
                <a href="index.php?action=login">← Back to Login</a>
                <span style="color: #ccc; margin: 0 8px;">|</span>
                <span id="resend-container">
                    <button type="button" id="resend-btn" onclick="resendOTP()" style="display: none;">Resend OTP</button>
                    <span id="resend-timer">Resend in: <span id="resend-countdown">60</span>s</span>
                </span>
            </div>
        </div>
    </div>
    
    <script>
        // OTP Expiry Timer (10 minutes)
        let otpTimeRemaining = 10 * 60; // 10 minutes in seconds
        
        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }
        
        function updateOTPTimer() {
            if (otpTimeRemaining <= 0) {
                document.getElementById('timer').innerHTML = '⚠️ OTP Code Expired! Please request a new one.';
                document.getElementById('timer').classList.add('danger');
                document.getElementById('otp').disabled = true;
                document.querySelector('button[type="submit"]').disabled = true;
                return;
            }
            
            const timerElement = document.getElementById('countdown');
            timerElement.textContent = formatTime(otpTimeRemaining);
            
            if (otpTimeRemaining <= 60) {
                document.getElementById('timer').classList.add('warning');
            }
            
            otpTimeRemaining--;
            setTimeout(updateOTPTimer, 1000);
        }
        
        // Resend Button Timer (60 seconds)
        let resendTimeRemaining = 60;
        
        function updateResendTimer() {
            if (resendTimeRemaining <= 0) {
                document.getElementById('resend-timer').style.display = 'none';
                document.getElementById('resend-btn').style.display = 'inline';
                return;
            }
            
            document.getElementById('resend-countdown').textContent = resendTimeRemaining;
            resendTimeRemaining--;
            setTimeout(updateResendTimer, 1000);
        }
        
        function resendOTP() {
            alert('Resend OTP functionality would be implemented here. For now, please use the back button to try again.');
        }
        
        // Input validation for OTP (numbers only)
        document.getElementById('otp').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // Start timers
        updateOTPTimer();
        updateResendTimer();
    </script>
</body>
</html>
