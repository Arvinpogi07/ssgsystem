<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

ini_set('display_errors', '0');
header('Content-Type: application/json');

$send = function($p, $c=200){ http_response_code($c); if (ob_get_length()) { @ob_clean(); } echo json_encode($p); exit(); };

if (!isLoggedIn()) { $send(['success'=>false,'error'=>'Not logged in'],401); }

$user_id = getUserId();

$recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$reply_to_id = isset($_POST['reply_to_id']) ? intval($_POST['reply_to_id']) : null;

if (!$recipient_id || $message === '') { $send(['success'=>false,'error'=>'Invalid input'],400); }

$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $recipient_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) { $send(['success'=>false,'error'=>'Recipient not found'],404); }

if (!empty($reply_to_id)) {
    $chk = $conn->prepare("SELECT id FROM chat_messages WHERE id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))");
    $chk->bind_param("iiiii", $reply_to_id, $user_id, $recipient_id, $recipient_id, $user_id);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) { $send(['success'=>false,'error'=>'Invalid reply target'],400); }
}

$hasReply = $conn->query("SHOW COLUMNS FROM chat_messages LIKE 'reply_to_message_id'");
if ($hasReply && $hasReply->num_rows === 1) {
    $ins = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message, reply_to_message_id) VALUES (?, ?, ?, ?)");
    $ins->bind_param("iisi", $user_id, $recipient_id, $message, $reply_to_id);
} else {
    $ins = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $ins->bind_param("iis", $user_id, $recipient_id, $message);
}

if ($ins->execute()) {
    $mid = $ins->insert_id;
    $n = $conn->prepare("INSERT INTO notifications (user_id, title, message, related_type, related_id) VALUES (?, ?, ?, ?, ?)");
    $title = 'New Message'; $msg = 'You have a new message.'; $type = 'chat';
    $n->bind_param("isssi", $recipient_id, $title, $msg, $type, $mid);
    $n->execute();
    $send(['success'=>true,'message_id'=>$mid]);
}

$send(['success'=>false,'error'=>'Failed to send message'],500);
?>

