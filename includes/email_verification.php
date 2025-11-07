<?php
/**
 * Email Verification Functions
 */

// Function to generate a random verification token
function generateVerificationToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Function to send verification email using Gmail SMTP
function sendVerificationEmail($email, $first_name, $verification_token) {
    // For now, we'll use the basic mail function but with better error handling
    $subject = "Email Verification - OMSC SSG Platform";
    
    // Create verification link
    $verification_link = "http://" . $_SERVER['HTTP_HOST'] . "/verify_email.php?token=" . $verification_token;
    
    // Email content
    $message = "
    <html>
    <head>
        <title>Email Verification</title>
    </head>
    <body>
        <h2>OMSC SSG Platform - Email Verification</h2>
        <p>Hello " . htmlspecialchars($first_name) . ",</p>
        <p>Thank you for registering with the OMSC SSG Platform. Please click the link below to verify your email address:</p>
        <p><a href='" . $verification_link . "'>" . $verification_link . "</a></p>
        <p>If you didn't register for an account, please ignore this email.</p>
        <p>Best regards,<br>The OMSC SSG Team</p>
    </body>
    </html>
    ";
    
    // Headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@omsc.edu.ph" . "\r\n";
    
    // Send email
    $result = mail($email, $subject, $message, $headers);
    
    // If mail fails, we can log the error for debugging
    if (!$result) {
        error_log("Failed to send email to: " . $email);
    }
    
    return $result;
}

// Function to send 6-digit verification code
function sendVerificationCode($email, $first_name, $verification_code) {
    $subject = "Email Verification Code - OMSC SSG Platform";
    
    // Email content with 6-digit code
    $message = "
    <html>
    <head>
        <title>Email Verification</title>
    </head>
    <body>
        <h2>OMSC SSG Platform - Email Verification</h2>
        <p>Hello " . htmlspecialchars($first_name) . ",</p>
        <p>Thank you for registering with the OMSC SSG Platform.</p>
        <p>Your 6-digit verification code is: <strong>" . $verification_code . "</strong></p>
        <p>Please enter this code on the registration page to verify your email address.</p>
        <p>This code will expire in 10 minutes.</p>
        <p>If you didn't register for an account, please ignore this email.</p>
        <p>Best regards,<br>The OMSC SSG Team</p>
    </body>
    </html>
    ";
    
    // Headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@omsc.edu.ph" . "\r\n";
    
    // Send email
    $result = mail($email, $subject, $message, $headers);
    
    // If mail fails, we can log the error for debugging
    if (!$result) {
        error_log("Failed to send verification code to: " . $email);
    }
    
    return $result;
}

// Function to verify email token
function verifyEmailToken($conn, $token) {
    // Check if token exists and is not expired
    $stmt = $conn->prepare("SELECT id, email_verified FROM users WHERE verification_token = ? AND verification_token_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // If email is not already verified, update the user
        if (!$user['email_verified']) {
            $update_stmt = $conn->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL, verification_token_expires = NULL WHERE verification_token = ?");
            $update_stmt->bind_param("s", $token);
            return $update_stmt->execute();
        }
        
        return true; // Email already verified
    }
    
    return false; // Invalid or expired token
}
?>