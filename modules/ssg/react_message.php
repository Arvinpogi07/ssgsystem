<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

ini_set('display_errors', '0');
header('Content-Type: application/json');

$send = function($p, $c=200){ http_response_code($c); if (ob_get_length()) { @ob_clean(); } echo json_encode($p); exit(); };

if (!isLoggedIn()) { $send(['success'=>false,'error'=>'Not logged in'],401); }

$userId = getUserId();
$messageId = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
$reaction = isset($_POST['reaction']) ? trim($_POST['reaction']) : '';

if (!$messageId || $reaction === '') { $send(['success'=>false,'error'=>'Invalid input'],400); }

// Ensure message exists
$msg = $conn->prepare('SELECT id FROM chat_messages WHERE id = ?');
$msg->bind_param('i', $messageId);
$msg->execute();
$res = $msg->get_result();
if ($res->num_rows === 0) { $send(['success'=>false,'error'=>'Message not found'],404); }

// Upsert reaction (toggle off if same reaction exists)
$check = $conn->prepare('SELECT reaction FROM chat_reactions WHERE message_id = ? AND user_id = ?');
$check->bind_param('ii', $messageId, $userId);
$check->execute();
$current = $check->get_result()->fetch_assoc();

if ($current && $current['reaction'] === $reaction) {
    $del = $conn->prepare('DELETE FROM chat_reactions WHERE message_id = ? AND user_id = ?');
    $del->bind_param('ii', $messageId, $userId);
    $del->execute();
    $send(['success'=>true, 'removed'=>true]);
} else if ($current) {
    $upd = $conn->prepare('UPDATE chat_reactions SET reaction = ? WHERE message_id = ? AND user_id = ?');
    $upd->bind_param('sii', $reaction, $messageId, $userId);
    $upd->execute();
    $send(['success'=>true]);
} else {
    $ins = $conn->prepare('INSERT INTO chat_reactions (message_id, user_id, reaction) VALUES (?, ?, ?)');
    $ins->bind_param('iis', $messageId, $userId, $reaction);
    $ins->execute();
    $send(['success'=>true]);
}
?>

