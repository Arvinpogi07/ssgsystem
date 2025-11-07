<?php
/**
 * SMS Sender Functions
 * 
 * This implementation provides a flexible SMS sending system that can work with multiple providers.
 * Currently configured to work with:
 * - Twilio (primary)
 * - Generic HTTP API (fallback)
 * - Demo mode (for testing)
 */

// Load SMS configuration
require_once 'sms_config.php';

/**
 * Send SMS verification code to a phone number
 * 
 * @param string $phone_number The phone number to send the SMS to
 * @param string $verification_code The 6-digit verification code
 * @return bool True if SMS was sent successfully, false otherwise
 */
function sendSMSVerification($phone_number, $verification_code) {
    // Format the phone number
    $formatted_phone = formatPhoneNumber($phone_number);
    
    // Semaphore implementation for rate limiting
    // Check if we can send an SMS (rate limiting)
    if (!acquireSMSSemaphore($formatted_phone)) {
        error_log("SMS rate limit exceeded for phone: $formatted_phone");
        return false;
    }
    
    // Create the message
    $message = "Your verification code is: $verification_code";
    
    // Send SMS based on configured provider
    $result = false;
    switch (SMS_PROVIDER) {
        case 'twilio':
            $result = sendViaTwilio($formatted_phone, $message);
            break;
        case 'generic':
            $result = sendViaGenericAPI($formatted_phone, $message);
            break;
        case 'demo':
        default:
            // In demo mode, log the SMS for testing purposes
            error_log("DEMO SMS VERIFICATION: Sending code $verification_code to $formatted_phone");
            // Also write to a file for easy access during testing
            file_put_contents('sms_log.txt', date('Y-m-d H:i:s') . " - Code: $verification_code, Phone: $formatted_phone\n", FILE_APPEND | LOCK_EX);
            $result = true;
    }
    
    // Clean up semaphore if SMS sending failed
    if (!$result) {
        releaseSMSSemaphore($formatted_phone);
    }
    
    return $result;
}

/**
 * Acquire semaphore for SMS sending (rate limiting)
 * 
 * @param string $phone_number The phone number to check
 * @param int $max_requests Maximum requests allowed per time period
 * @param int $time_period Time period in seconds
 * @return bool True if semaphore acquired, false if rate limit exceeded
 */
function acquireSMSSemaphore($phone_number, $max_requests = 3, $time_period = 300) {
    // Using file-based semaphore (could be replaced with Redis or database)
    $semaphore_file = sys_get_temp_dir() . '/sms_semaphore_' . md5($phone_number) . '.json';
    
    // Check if semaphore file exists
    if (file_exists($semaphore_file)) {
        $data = json_decode(file_get_contents($semaphore_file), true);
        if (!is_array($data)) {
            $data = [];
        }
        
        $now = time();
        
        // Clean up old entries
        $valid_requests = [];
        foreach ($data as $timestamp) {
            if ($now - $timestamp < $time_period) {
                $valid_requests[] = $timestamp;
            }
        }
        
        // Check if we've exceeded the limit
        if (count($valid_requests) >= $max_requests) {
            return false; // Rate limit exceeded
        }
        
        // Add current request
        $valid_requests[] = $now;
        file_put_contents($semaphore_file, json_encode($valid_requests));
        return true;
    } else {
        // First request for this phone number
        file_put_contents($semaphore_file, json_encode([time()]));
        return true;
    }
}

/**
 * Release semaphore for SMS sending (cleanup old entries)
 * 
 * @param string $phone_number The phone number to clean up
 */
function releaseSMSSemaphore($phone_number) {
    // Clean up old semaphore entries to prevent file bloat
    $semaphore_file = sys_get_temp_dir() . '/sms_semaphore_' . md5($phone_number) . '.json';
    
    if (file_exists($semaphore_file)) {
        $data = json_decode(file_get_contents($semaphore_file), true);
        if (is_array($data)) {
            $now = time();
            $valid_requests = [];
            foreach ($data as $timestamp) {
                // Keep entries from last hour only
                if ($now - $timestamp < 3600) {
                    $valid_requests[] = $timestamp;
                }
            }
            
            // Only write back if there are still valid requests
            if (!empty($valid_requests)) {
                file_put_contents($semaphore_file, json_encode($valid_requests));
            } else {
                // Remove the file if no valid requests remain
                unlink($semaphore_file);
            }
        }
    }
}

/**
 * Send SMS via Twilio API
 * 
 * @param string $phone_number The formatted phone number
 * @param string $message The message to send
 * @return bool True if SMS was sent successfully
 */
function sendViaTwilio($phone_number, $message) {
    // Check if credentials are configured
    if (TWILIO_SID === 'your_twilio_account_sid' || 
        TWILIO_TOKEN === 'your_twilio_auth_token' || 
        TWILIO_PHONE_NUMBER === 'your_twilio_phone_number') {
        error_log("Twilio credentials not configured. SMS not sent.");
        return false;
    }
    
    // Twilio API endpoint
    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . TWILIO_SID . '/Messages.json';
    
    // Prepare the data
    $data = [
        'From' => TWILIO_PHONE_NUMBER,
        'To' => $phone_number,
        'Body' => $message
    ];
    
    // Initialize cURL
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($curl, CURLOPT_USERPWD, TWILIO_SID . ':' . TWILIO_TOKEN);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    // Execute the request
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    // Check if the request was successful
    if ($http_code >= 200 && $http_code < 300) {
        error_log("SMS sent successfully via Twilio to $phone_number");
        return true;
    } else {
        error_log("Failed to send SMS via Twilio. HTTP Code: $http_code, Response: $response");
        return false;
    }
}

/**
 * Send SMS via Generic HTTP API
 * 
 * @param string $phone_number The formatted phone number
 * @param string $message The message to send
 * @return bool True if SMS was sent successfully
 */
function sendViaGenericAPI($phone_number, $message) {
    // Check if API URL and key are configured
    if (GENERIC_SMS_API_URL === 'https://api.example.com/sms' || 
        GENERIC_SMS_API_KEY === 'your_api_key') {
        error_log("Generic SMS API credentials not configured. SMS not sent.");
        return false;
    }
    
    // Prepare the data (this will vary based on the API provider)
    $data = [
        'to' => $phone_number,
        'message' => $message,
        'api_key' => GENERIC_SMS_API_KEY
    ];
    
    // Initialize cURL
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, GENERIC_SMS_API_URL);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($curl, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GENERIC_SMS_API_KEY
    ]);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    // Execute the request
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    // Check if the request was successful
    if ($http_code >= 200 && $http_code < 300) {
        error_log("SMS sent successfully via Generic API to $phone_number");
        return true;
    } else {
        error_log("Failed to send SMS via Generic API. HTTP Code: $http_code, Response: $response");
        return false;
    }
}

/**
 * Format phone number for SMS sending
 * 
 * @param string $phone_number The phone number to format
 * @return string The formatted phone number
 */
function formatPhoneNumber($phone_number) {
    // Remove all non-digit characters
    $phone_number = preg_replace('/[^0-9]/', '', $phone_number);
    
    // If it starts with 0, replace with country code (assuming Philippines +63)
    if (substr($phone_number, 0, 1) === '0') {
        $phone_number = '+63' . substr($phone_number, 1);
    }
    
    // If it doesn't start with +, add +63 (assuming Philippines)
    if (substr($phone_number, 0, 1) !== '+') {
        $phone_number = '+63' . $phone_number;
    }
    
    return $phone_number;
}

/**
 * Test SMS sending function
 * 
 * @param string $phone_number The phone number to test with
 * @return bool True if test was successful
 */
function testSMSSending($phone_number) {
    $test_code = '123456';
    return sendSMSVerification($phone_number, $test_code);
}
?>