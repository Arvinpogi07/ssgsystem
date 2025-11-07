<?php
/**
 * System Verification Script
 * This script verifies that all components are properly installed
 */

echo "<h1>OMSC SSG Platform - System Verification</h1>\n";

// Check PHP version
echo "<h2>PHP Environment</h2>\n";
echo "<p>PHP Version: " . phpversion() . "</p>\n";
echo "<p>Required extensions:</p>\n";
$required_extensions = ['mysqli', 'session', 'json', 'fileinfo'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p style='color: green;'>✓ $ext: Enabled</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $ext: Missing</p>\n";
    }
}

// Check file structure
echo "<h2>File Structure</h2>\n";
$required_dirs = ['assets', 'includes', 'modules', 'uploads'];
foreach ($required_dirs as $dir) {
    if (is_dir($dir)) {
        echo "<p style='color: green;'>✓ $dir: Exists</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $dir: Missing</p>\n";
    }
}

$required_files = [
    'includes/db_connect.php',
    'includes/auth.php',
    'includes/header.php',
    'includes/footer.php',
    'login.php',
    'index.php',
    'logout.php',
    'database_schema.sql'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file: Exists</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $file: Missing</p>\n";
    }
}

// Check module structure
echo "<h2>Module Structure</h2>\n";
$modules = ['admin', 'sas', 'campus_director', 'adviser', 'ssg', 'student'];
foreach ($modules as $module) {
    if (is_dir("modules/$module")) {
        echo "<p style='color: green;'>✓ modules/$module: Exists</p>\n";
        // Check for dashboard
        if (file_exists("modules/$module/dashboard.php")) {
            echo "<p style='color: green;'>✓ modules/$module/dashboard.php: Exists</p>\n";
        } else {
            echo "<p style='color: red;'>✗ modules/$module/dashboard.php: Missing</p>\n";
        }
    } else {
        echo "<p style='color: red;'>✗ modules/$module: Missing</p>\n";
    }
}

// Check assets
echo "<h2>Assets</h2>\n";
$asset_files = [
    'assets/css/style.css',
    'assets/css/login.css',
    'assets/js/main.js'
];

foreach ($asset_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file: Exists</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $file: Missing</p>\n";
    }
}

echo "<h2>Next Steps</h2>\n";
echo "<p>1. Ensure your web server is running</p>\n";
echo "<p>2. Create the database and import database_schema.sql</p>\n";
echo "<p>3. Configure database connection in includes/db_connect.php</p>\n";
echo "<p>4. Ensure uploads directory has write permissions</p>\n";
echo "<p>5. Access the application at your web server's URL</p>\n";
echo "<p>6. Login with default credentials (username: admin, password: password)</p>\n";

echo "<h2>Default Users</h2>\n";
echo "<p>All default users have password 'password':</p>\n";
$users = ['admin', 'sas_coordinator', 'campus_director', 'adviser', 'co_adviser', 'ssg_officer', 'student'];
foreach ($users as $user) {
    echo "<p>• $user</p>\n";
}
?>