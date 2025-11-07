<?php
/**
 * Email Verification Upgrade Script
 * Adds email verification fields to the users table
 */

require_once __DIR__ . '/../includes/db_connect.php';

echo "Upgrading database for email verification...\n";

// Add email verification fields to users table
$queries = [
    "ALTER TABLE users ADD COLUMN email_verified BOOLEAN DEFAULT FALSE AFTER email",
    "ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) NULL AFTER email_verified",
    "ALTER TABLE users ADD COLUMN verification_token_expires TIMESTAMP NULL AFTER verification_token"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "Successfully executed: $query\n";
    } else {
        // Check if the error is because the column already exists
        if (strpos($conn->error, 'Duplicate column name') !== false) {
            echo "Column already exists, skipping: $query\n";
        } else {
            echo "Error executing query: $query\nError: " . $conn->error . "\n";
        }
    }
}

echo "Email verification upgrade complete!\n";
?>