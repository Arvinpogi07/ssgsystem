<?php
header('Content-Type: application/json');

// Check if query parameter is provided
if (!isset($_GET['query'])) {
    echo json_encode([]);
    exit();
}

$query = trim($_GET['query']);

if (empty($query)) {
    echo json_encode([]);
    exit();
}

// Include database connection
require_once '../includes/db_connect.php';

// Search for users whose username, first name, or last name matches the query
$stmt = $conn->prepare("SELECT id, username, first_name, last_name FROM users WHERE (username LIKE ? OR first_name LIKE ? OR last_name LIKE ?) AND is_active = 1 ORDER BY first_name, last_name LIMIT 10");
$searchTerm = "%$query%";
$stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

echo json_encode($users);
?>