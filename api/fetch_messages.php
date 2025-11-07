<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

// Ensure clean JSON output
header('Content-Type: application/json');

$sendJson = function(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    if (ob_get_length()) { @ob_clean(); }
    echo json_encode($payload);
    exit();
};

// Check if user is logged in
if (!isLoggedIn()) {
    $sendJson(['success' => false, 'error' => 'Not logged in'], 401);
}

$user_id = getUserId();
$recipient_id = isset($_GET['recipient_id']) ? intval($_GET['recipient_id']) : 0;
$last_message_id = isset($_GET['last_message_id']) ? intval($_GET['last_message_id']) : 0;

// Validate input
if (!$recipient_id) {
    $sendJson(['success' => false, 'error' => 'Invalid recipient'], 400);
}

// Check if recipient exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $recipient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $sendJson(['success' => false, 'error' => 'Recipient not found'], 404);
}

// Fetch new messages
if ($last_message_id > 0) {
    $stmt = $conn->prepare("SELECT cm.*, u.first_name, u.last_name FROM chat_messages cm JOIN users u ON cm.sender_id = u.id WHERE cm.id > ? AND ((cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?)) ORDER BY cm.created_at ASC");
    $stmt->bind_param("iiiii", $last_message_id, $user_id, $recipient_id, $recipient_id, $user_id);
} else {
    $stmt = $conn->prepare("SELECT cm.*, u.first_name, u.last_name FROM chat_messages cm JOIN users u ON cm.sender_id = u.id WHERE (cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?) ORDER BY cm.created_at ASC");
    $stmt->bind_param("iiii", $user_id, $recipient_id, $recipient_id, $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    // Format the message data for the frontend
    $formatted_message = [
        'id' => $row['id'],
        'sender_id' => $row['sender_id'],
        'receiver_id' => $row['receiver_id'],
        'message' => $row['message'],
        'created_at' => $row['created_at'],
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'is_read' => $row['is_read'] ?? 0
    ];
    
    // Add reply_to_message_id if it exists
    if (isset($row['reply_to_message_id'])) {
        $formatted_message['reply_to_message_id'] = $row['reply_to_message_id'];
    }
    
    $messages[] = $formatted_message;
}

$sendJson(['success' => true, 'messages' => $messages]);
?>