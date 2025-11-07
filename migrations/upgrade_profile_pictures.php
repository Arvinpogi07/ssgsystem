<?php
/**
 * Profile Pictures Upgrade Script
 * Ensures profile pictures directory exists
 */

echo "Upgrading profile pictures functionality...\n";

// Create profile pictures directory if it doesn't exist
$profile_dir = '../uploads/profile_pictures';
if (!file_exists($profile_dir)) {
    if (mkdir($profile_dir, 0755, true)) {
        echo "Created profile pictures directory: $profile_dir\n";
    } else {
        echo "Error: Could not create profile pictures directory: $profile_dir\n";
        exit(1);
    }
} else {
    echo "Profile pictures directory already exists: $profile_dir\n";
}

// Check if directory is writable
if (is_writable($profile_dir)) {
    echo "Profile pictures directory is writable\n";
} else {
    echo "Warning: Profile pictures directory is not writable. Please check permissions.\n";
}

echo "Profile pictures upgrade complete!\n";
?>