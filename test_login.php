<?php
session_start();
require_once 'includes/db_connect.php';

// Test the database connection
if ($conn->ping()) {
    echo "Database connection is working\n";
} else {
    echo "Database connection failed: " . $conn->error . "\n";
    exit;
}

// Check which database we're connected to
$result = $conn->query("SELECT DATABASE() as db_name");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Connected to database: " . $row['db_name'] . "\n";
} else {
    echo "Failed to get database name: " . $conn->error . "\n";
}

// Show all tables
$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "Tables in database:\n";
    while ($row = $result->fetch_array()) {
        echo "- " . $row[0] . "\n";
    }
} else {
    echo "Failed to show tables: " . $conn->error . "\n";
}

// Try to describe the users table
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "Users table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "Failed to describe users table: " . $conn->error . "\n";
}

$conn->close();
?>