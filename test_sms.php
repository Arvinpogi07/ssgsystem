<?php
require_once 'includes/sms_sender.php';

echo "<h1>SMS Sending Test</h1>";

// Test phone number formatting
$test_numbers = [
    "09123456789",
    "+639123456789",
    "9123456789",
    "(0912) 345-6789"
];

echo "<h2>Phone Number Formatting Test</h2>";
foreach ($test_numbers as $number) {
    $formatted = formatPhoneNumber($number);
    echo "<p>Original: $number → Formatted: $formatted</p>";
}

// Test SMS sending (this will just log in demo mode)
echo "<h2>SMS Sending Test</h2>";
$test_code = "123456";
$test_phone = "09123456789";
$formatted_phone = formatPhoneNumber($test_phone);

echo "<p>Sending verification code $test_code to $formatted_phone</p>";

// Show current configuration
echo "<h3>Current Configuration</h3>";
echo "<p>SMS Provider: " . (defined('SMS_PROVIDER') ? SMS_PROVIDER : 'Not defined') . "</p>";
echo "<p>Demo Mode: " . (defined('DEMO_MODE') && DEMO_MODE ? 'Enabled' : 'Disabled') . "</p>";

$result = sendSMSVerification($formatted_phone, $test_code);

if ($result) {
    echo "<p class='text-success'>✓ SMS sending function executed successfully</p>";
    if (defined('DEMO_MODE') && DEMO_MODE) {
        echo "<p class='text-info'>In demo mode, the SMS is logged to sms_log.txt instead of being sent.</p>";
    }
} else {
    echo "<p class='text-danger'>✗ SMS sending function failed</p>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>To use real SMS sending:</li>";
echo "<ul>";
echo "<li>Set SMS_PROVIDER to 'twilio' or 'generic' in includes/sms_config.php</li>";
echo "<li>Add your API credentials to includes/sms_config.php</li>";
echo "</ul>";
echo "<li>To test the full registration flow:</li>";
echo "<ul>";
echo "<li>Go to <a href='register.php'>Registration Page</a></li>";
echo "<li>Fill out the registration form with a contact number</li>";
echo "<li>Submit the form</li>";
echo "<li>You'll be redirected to the phone verification page</li>";
echo "<li>Enter the 6-digit code shown on screen (in demo mode)</li>";
echo "<li>Your account will be verified and activated</li>";
echo "</ul>";
echo "</ol>";

// Show SMS log if it exists
if (file_exists('sms_log.txt')) {
    echo "<h2>Recent SMS Logs</h2>";
    $logs = file('sms_log.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $recent_logs = array_slice($logs, -5); // Show last 5 entries
    foreach ($recent_logs as $log) {
        echo "<p>$log</p>";
    }
    echo "<p><a href='clear_sms_log.php'>Clear SMS Log</a></p>";
}
?>