<?php
// Test script to verify installation
require_once 'includes/db_connect.php';

echo "<h1>OMSC SSG Platform - Installation Test</h1>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
if ($conn) {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Test if tables exist
    $tables = ['users', 'documents', 'document_reviews', 'announcements', 'feedback', 'chat_messages', 'notifications', 'activity_logs'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' missing</p>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ Database connection failed: " . $conn->connect_error . "</p>";
}

// Test required directories
echo "<h2>Directory Test</h2>";
$directories = ['assets', 'includes', 'modules', 'uploads'];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "<p style='color: green;'>✓ Directory '$dir' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Directory '$dir' missing</p>";
    }
}

// Test required files
echo "<h2>File Test</h2>";
$files = [
    'includes/db_connect.php',
    'includes/auth.php',
    'login.php',
    'index.php',
    'logout.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ File '$file' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ File '$file' missing</p>";
    }
}

echo "<h2>PHP Configuration</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQLi Extension: " . (extension_loaded('mysqli') ? "<span style='color: green;'>Enabled</span>" : "<span style='color: red;'>Disabled</span>") . "</p>";
echo "<p>File Uploads: " . (ini_get('file_uploads') ? "<span style='color: green;'>Enabled</span>" : "<span style='color: red;'>Disabled</span>") . "</p>";
echo "<p>Upload Max Size: " . ini_get('upload_max_filesize') . "</p>";

echo "<h2>Next Steps</h2>";
echo "<p>If all tests pass, you can access the application at: <a href='login.php'>Login Page</a></p>";
echo "<p>Default credentials: username: admin, password: password</p>";
?>