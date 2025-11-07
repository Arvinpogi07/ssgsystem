<?php
require_once 'includes/db_connect.php';

// Check if chat_hidden_contacts table exists
$result = $conn->query('DESCRIBE chat_hidden_contacts');
if ($result) {
    echo "chat_hidden_contacts table exists\n";
    while ($row = $result->fetch_assoc()) {
        echo '- ' . $row['Field'] . ' ' . $row['Type'] . "\n";
    }
} else {
    echo 'chat_hidden_contacts table does not exist or error: ' . $conn->error . "\n";
}

$conn->close();
?>