<?php
require_once 'includes/db_connect.php';

// Check number of announcements
$result = $conn->query('SELECT COUNT(*) as count FROM announcements');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Number of announcements: " . $row['count'] . "\n";
} else {
    echo "Error: " . $conn->error . "\n";
}

// Check announcements table structure
$result = $conn->query('DESCRIBE announcements');
if ($result) {
    echo "\nannouncements table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " " . $row['Type'] . " " . $row['Null'] . " " . $row['Key'] . " " . $row['Default'] . "\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

$conn->close();
?>