<?php
require_once 'includes/sms_sender.php';

echo "<h1>SMS Semaphore Test</h1>";

// Test phone number
$test_phone = "09123456789";
$test_code = "123456";

echo "<h2>Testing SMS Rate Limiting</h2>";

// Test 1: Send first SMS (should succeed)
echo "<h3>Test 1: First SMS</h3>";
$result1 = sendSMSVerification($test_phone, $test_code);
echo $result1 ? "<p style='color: green;'>✓ First SMS sent successfully</p>" : "<p style='color: red;'>✗ First SMS failed</p>";

// Test 2: Send second SMS (should succeed)
echo "<h3>Test 2: Second SMS</h3>";
$result2 = sendSMSVerification($test_phone, $test_code);
echo $result2 ? "<p style='color: green;'>✓ Second SMS sent successfully</p>" : "<p style='color: red;'>✗ Second SMS failed</p>";

// Test 3: Send third SMS (should succeed)
echo "<h3>Test 3: Third SMS</h3>";
$result3 = sendSMSVerification($test_phone, $test_code);
echo $result3 ? "<p style='color: green;'>✓ Third SMS sent successfully</p>" : "<p style='color: red;'>✗ Third SMS failed</p>";

// Test 4: Send fourth SMS (should fail due to rate limiting)
echo "<h3>Test 4: Fourth SMS (should be rate limited)</h3>";
$result4 = sendSMSVerification($test_phone, $test_code);
echo !$result4 ? "<p style='color: green;'>✓ Fourth SMS correctly rate limited</p>" : "<p style='color: red;'>✗ Fourth SMS should have been rate limited</p>";

echo "<h2>Explanation</h2>";
echo "<p>The semaphore implementation limits each phone number to 3 SMS requests per 5 minutes (300 seconds).</p>";
echo "<p>This prevents abuse and helps manage API costs.</p>";
echo "<p>In a production environment, you might want to adjust these limits based on your SMS provider's guidelines.</p>";

echo "<h2>Next Steps</h2>";
echo "<ul>";
echo "<li>Test with different phone numbers</li>";
echo "<li>Check the semaphore files in your system's temp directory</li>";
echo "<li>Adjust the rate limiting parameters in the acquireSMSSemaphore function</li>";
echo "</ul>";

echo "<p><a href='register.php'>Back to Registration</a></p>";
?>