<?php
require_once 'includes/db_connect.php';

// Check number of chat messages
$result = $conn->query('SELECT COUNT(*) as count FROM chat_messages');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Number of chat messages: " . $row['count'] . "\n";
} else {
    echo "Error: " . $conn->error . "\n";
}

// Check number of users
$result = $conn->query('SELECT COUNT(*) as count FROM users');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Number of users: " . $row['count'] . "\n";
} else {
    echo "Error: " . $conn->error . "\n";
}

$conn->close();
?>