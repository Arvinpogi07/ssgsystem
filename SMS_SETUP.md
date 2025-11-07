# SMS Setup Guide

This guide explains how to configure real SMS sending for the registration system.

## Current Configuration

The system is currently configured in **demo mode**, which means:
- Verification codes are displayed on screen for testing
- SMS messages are logged to `sms_log.txt` instead of being sent
- No real SMS messages are sent

## Setting Up Real SMS Sending

### Option 1: Twilio (Recommended)

1. Sign up for a Twilio account at https://www.twilio.com
2. Get your Account SID, Auth Token, and a Twilio phone number
3. Update `includes/sms_config.php`:
   ```php
   define('SMS_PROVIDER', 'twilio');
   define('TWILIO_SID', 'your_actual_account_sid');
   define('TWILIO_TOKEN', 'your_actual_auth_token');
   define('TWILIO_PHONE_NUMBER', 'your_twilio_phone_number');
   define('DEMO_MODE', false);
   define('DEMO_CODE_DISPLAY', false);
   ```

### Option 2: Generic HTTP API

1. Obtain API credentials from your SMS provider
2. Update `includes/sms_config.php`:
   ```php
   define('SMS_PROVIDER', 'generic');
   define('GENERIC_SMS_API_URL', 'https://api.yoursmsprovider.com/send');
   define('GENERIC_SMS_API_KEY', 'your_api_key');
   define('DEMO_MODE', false);
   define('DEMO_CODE_DISPLAY', false);
   ```

### Option 3: Custom Implementation

If you have a different SMS provider:
1. Edit `includes/sms_sender.php`
2. Add a new function similar to `sendViaTwilio()` or `sendViaGenericAPI()`
3. Update the `sendSMSVerification()` function to use your new provider

## Testing

After configuration:
1. Visit `test_sms.php` to verify the setup
2. Check `sms_log.txt` for logged messages (in demo mode)
3. Test the full registration flow at `register.php`

## Troubleshooting

- Ensure cURL extension is enabled in PHP
- Check that your firewall allows outbound HTTPS connections
- Verify API credentials are correct
- Check PHP error logs for any issues