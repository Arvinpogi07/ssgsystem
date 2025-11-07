<?php
// Migration to add chat archived contacts functionality
require_once 'db_connect.php';

try {
    // Create chat_archived_contacts table
    $sql = "CREATE TABLE IF NOT EXISTS chat_archived_contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        archived_user_id INT NOT NULL,
        archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (archived_user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_archived_contact (user_id, archived_user_id)
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Table chat_archived_contacts created successfully\n";
    } else {
        echo "Error creating table chat_archived_contacts: " . $conn->error . "\n";
    }
    
    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage() . "\n";
}

$conn->close();
?>