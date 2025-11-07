<?php
// Clear SMS log file
if (file_exists('sms_log.txt')) {
    unlink('sms_log.txt');
    echo "SMS log cleared successfully.";
} else {
    echo "No SMS log file found.";
}

echo "<br><br><a href='test_sms.php'>Back to SMS Test</a>";
?>