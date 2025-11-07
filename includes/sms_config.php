<?php
/**
 * SMS Configuration File
 * 
 * This file contains the configuration settings for SMS sending.
 * Update these values with your actual credentials from your SMS provider.
 */

// SMS Provider Configuration
// Set to 'twilio' for Twilio, 'generic' for generic HTTP API, or 'demo' for testing
define('SMS_PROVIDER', 'demo');

// Twilio Configuration (if using Twilio)
define('TWILIO_SID', 'your_twilio_account_sid');
define('TWILIO_TOKEN', 'your_twilio_auth_token');
define('TWILIO_PHONE_NUMBER', 'your_twilio_phone_number');

// Generic HTTP API Configuration (if using generic provider)
define('GENERIC_SMS_API_URL', 'https://api.example.com/sms');
define('GENERIC_SMS_API_KEY', 'your_api_key');

// Demo mode settings (for testing without actual SMS)
define('DEMO_MODE', true);
define('DEMO_CODE_DISPLAY', true); // Show code on verification page for testing
?>