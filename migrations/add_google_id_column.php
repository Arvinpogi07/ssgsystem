<?php
/**
 * Migration to add google_id column to users table
 */

require_once 'includes/db_connect.php';

echo "Adding google_id column to users table...\n";

// Add google_id column to users table
$queries = [
    "ALTER TABLE users ADD COLUMN google_id VARCHAR(255) NULL UNIQUE AFTER verification_token_expires"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "✓ Successfully executed: $query\n";
    } else {
        echo "✗ Error executing: $query\n";
        echo "Error: " . $conn->error . "\n";
    }
}

echo "Migration completed.\n";
?>