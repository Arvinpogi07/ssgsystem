<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

// Ensure clean JSON output
ini_set('display_errors', '0');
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

// Get POST data
$recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$reply_to_id = isset($_POST['reply_to_id']) ? intval($_POST['reply_to_id']) : null;

// Validate input
if (!$recipient_id || empty($message)) {
    $sendJson(['success' => false, 'error' => 'Invalid input'], 400);
}

// Check if recipient exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $recipient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $sendJson(['success' => false, 'error' => 'Recipient not found'], 404);
}

// If replying, validate referenced message belongs to this conversation
if (!empty($reply_to_id)) {
    $replyCheck = $conn->prepare("SELECT id FROM chat_messages WHERE id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))");
    $replyCheck->bind_param("iiiii", $reply_to_id, $user_id, $recipient_id, $recipient_id, $user_id);
    $replyCheck->execute();
    $replyRes = $replyCheck->get_result();
    if ($replyRes->num_rows === 0) {
        $sendJson(['success' => false, 'error' => 'Invalid reply target'], 400);
    }
}

// Insert message into database
// Add reply_to_message_id column support if present
$hasReplyColumn = false;
$colCheck = $conn->query("SHOW COLUMNS FROM chat_messages LIKE 'reply_to_message_id'");
if ($colCheck && $colCheck->num_rows === 1) { $hasReplyColumn = true; }

if ($hasReplyColumn) {
    $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message, reply_to_message_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iisi", $user_id, $recipient_id, $message, $reply_to_id);
} else {
    $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $recipient_id, $message);
}

if ($stmt->execute()) {
    $insertedId = $stmt->insert_id;
    // Send notification to recipient
    $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, related_type, related_id) VALUES (?, ?, ?, ?, ?)");
    $notification_title = "New Message";
    $notification_message = "You have a new message from a student.";
    $related_type = 'chat';
    $notification_stmt->bind_param("isssi", $recipient_id, $notification_title, $notification_message, $related_type, $insertedId);
    $notification_stmt->execute();
    
    $sendJson(['success' => true, 'message_id' => $insertedId]);
} else {
    $sendJson(['success' => false, 'error' => 'Failed to send message'], 500);
}
?>