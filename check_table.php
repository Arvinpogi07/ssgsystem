<?php
require_once 'includes/db_connect.php';

// Check chat_messages table structure
$result = $conn->query('DESCRIBE chat_messages');
if ($result) {
    echo "chat_messages table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " " . $row['Type'] . " " . $row['Null'] . " " . $row['Key'] . " " . $row['Default'] . "\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

// Check users table structure
$result = $conn->query('DESCRIBE users');
if ($result) {
    echo "\nusers table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " " . $row['Type'] . " " . $row['Null'] . " " . $row['Key'] . " " . $row['Default'] . "\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

$conn->close();
?>