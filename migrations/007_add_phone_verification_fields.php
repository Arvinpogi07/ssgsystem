<?php
/**
 * Migration 007: Add phone verification fields to users table
 * 
 * This migration adds phone verification fields to the users table:
 * - phone_verified: BOOLEAN - indicates if phone number is verified
 * - phone_verification_code: VARCHAR(6) - 6-digit verification code
 * - phone_verification_expires: TIMESTAMP - expiration time for verification code
 */

require_once 'includes/db_connect.php';

echo "Running migration 007: Add phone verification fields to users table\n";

try {
    // Add phone verification fields to users table
    $sql = "ALTER TABLE users 
            ADD COLUMN phone_verified BOOLEAN DEFAULT FALSE,
            ADD COLUMN phone_verification_code VARCHAR(6) NULL,
            ADD COLUMN phone_verification_expires TIMESTAMP NULL";
    
    if ($conn->query($sql) === TRUE) {
        echo "✓ Successfully added phone verification fields to users table\n";
    } else {
        echo "✗ Error adding phone verification fields: " . $conn->error . "\n";
    }
    
    // Update existing users to have phone_verified = TRUE (since they were already verified via email)
    $sql = "UPDATE users SET phone_verified = TRUE WHERE email_verified = TRUE";
    
    if ($conn->query($sql) === TRUE) {
        echo "✓ Successfully updated existing users to have phone_verified = TRUE\n";
    } else {
        echo "✗ Error updating existing users: " . $conn->error . "\n";
    }
    
    echo "Migration 007 completed successfully!\n";
    
} catch (Exception $e) {
    echo "✗ Error running migration 007: " . $e->getMessage() . "\n";
}
?>