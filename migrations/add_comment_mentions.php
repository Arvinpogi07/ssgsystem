<?php
// Migration to add comment mentions functionality
require_once '../includes/db_connect.php';

try {
    // Create comment_mentions table
    $sql = "CREATE TABLE IF NOT EXISTS comment_mentions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comment_id INT NOT NULL,
        mentioned_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (comment_id) REFERENCES announcement_comments(id) ON DELETE CASCADE,
        FOREIGN KEY (mentioned_user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_comment_mention (comment_id, mentioned_user_id)
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Table comment_mentions created successfully\n";
    } else {
        echo "Error creating table comment_mentions: " . $conn->error . "\n";
    }
    
    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage() . "\n";
}

$conn->close();
?>