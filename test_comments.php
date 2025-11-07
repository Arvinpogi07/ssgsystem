<?php
require_once 'includes/db_connect.php';

// Test the comment system
echo "Testing comment system...\n";

// Check if announcement_comments table exists
$result = $conn->query("SHOW TABLES LIKE 'announcement_comments'");
if ($result && $result->num_rows > 0) {
    echo "✓ announcement_comments table exists\n";
    
    // Check table structure
    $result = $conn->query("DESCRIBE announcement_comments");
    if ($result) {
        echo "✓ Table structure:\n";
        while ($row = $result->fetch_assoc()) {
            echo "  - " . $row['Field'] . " " . $row['Type'] . "\n";
        }
    }
} else {
    echo "✗ announcement_comments table does not exist\n";
}

// Check if we can insert a test comment
$stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment) VALUES (?, ?, ?)");
if ($stmt) {
    echo "✓ Prepared statement for comment insertion created successfully\n";
    $stmt->close();
} else {
    echo "✗ Error creating prepared statement: " . $conn->error . "\n";
}

$conn->close();
echo "Test completed.\n";
?>